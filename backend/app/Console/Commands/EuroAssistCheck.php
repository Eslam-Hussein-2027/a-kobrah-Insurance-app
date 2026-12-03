<?php

namespace App\Console\Commands;

use App\Enums\TravelZone;
use App\Services\Travel\EuroAssist\EuroAssistClient;
use App\Services\Travel\EuroAssist\EuroAssistDraft;
use App\Services\Travel\EuroAssist\EuroAssistErrorType;
use App\Services\Travel\EuroAssist\EuroAssistException;
use App\Services\Travel\EuroAssist\EuroAssistLookups;
use App\Services\Travel\EuroAssist\EuroAssistPolicyInput;
use App\Services\Travel\EuroAssist\EuroAssistTraveller;
use App\Services\Travel\EuroAssistMode;
use App\Support\Country;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Check of the link with Euro Assist: the username and password, the address, and the plans, zones and
 * countries the company's account may use. With --quote, one draft policy is created for a test
 * traveller to show Euro Assist's full answer (premium, currency, number); it is never published.
 */
class EuroAssistCheck extends Command
{
    protected $signature = 'euroassist:check
        {--quote : Also create one DRAFT policy for a test traveller and show Euro Assist\'s answer (never published)}
        {--raw : Also show the first items of their lists as they send them}';

    protected $description = 'Check the account and connection to Euro Assist (travel policies)';

    private const OTHER_HOSTS = ['https://travelpolicy-api.euro-assist.com', 'https://travelpolicy.euro-assist.com'];

    /** Warnings found in the account's lists (wrong plan, unknown zone, Libya missing…). */
    private int $problems = 0;

    public function handle(EuroAssistClient $client): int
    {
        $mode = EuroAssistMode::current();
        $this->line('Mode: <info>'.$mode->value.'</info>  ('.match ($mode) {
            EuroAssistMode::Off => 'not linked: travel prices from our table',
            EuroAssistMode::Live => 'Euro Assist prices; paid policies are published there',
        }.')');

        if ($mode->liveBlockedByTestPayments()) {
            $this->warn('Payments are in test mode (simulator / DPAY sandbox): prices come from Euro Assist, but policies are NOT published there.');
        }

        if (! $client->isConfigured()) {
            $this->error('EUROASSIST_USERNAME / EUROASSIST_PASSWORD are not set in .env');

            return self::FAILURE;
        }

        $client = $this->findLogin($client);

        if ($client === null) {
            return self::FAILURE;
        }

        [$client, $lookups] = $this->findLookups($client);

        if ($lookups === null) {
            return self::FAILURE;
        }

        if ($this->option('raw')) {
            $this->showRaw($client);
        }

        $this->showLookups($lookups);

        if ($this->option('quote') && ! $this->quote($client, $lookups)) {
            return self::FAILURE;
        }

        if ($this->problems > 0) {
            $this->warn('Done, with '.$this->problems.' warning(s) above: fix them in .env, then run this again.');
        } else {
            $this->info('All good.');
        }

        return self::SUCCESS;
    }

    /** Log in at the configured address, or find the one that answers (the guide names two hosts). */
    private function findLogin(EuroAssistClient $client): ?EuroAssistClient
    {
        $configured = $client->baseUrl();
        $hosts = array_values(array_unique([$configured, ...self::OTHER_HOSTS]));
        $last = null;
        $noAnswer = [];

        foreach ($hosts as $host) {
            $candidate = $client->withAddress($host, (string) config('insurance.euroassist.policy_path'));
            $this->line('Server: '.$host);

            try {
                $expires = $candidate->login();
            } catch (EuroAssistException $exception) {
                $last = $exception;
                $this->line('  login: <comment>'.$exception->type->value.'</comment> — '.$exception->getMessage());

                if ($exception->type === EuroAssistErrorType::Connection) {
                    $noAnswer[] = (string) parse_url($host, PHP_URL_HOST);
                }

                // Wrong username or password: another address would not help.
                if ($exception->type === EuroAssistErrorType::Unauthorized || $exception->type === EuroAssistErrorType::Rejected) {
                    break;
                }

                continue;
            }

            $this->info('  Login: accepted'.($expires ? ' (token valid until '.$expires->toDateTimeString().' UTC)' : ''));

            if ($host !== $configured) {
                $this->warn("  Set this in .env: EUROASSIST_BASE_URL={$host}");
            }

            return $candidate;
        }

        $this->error('Login failed'.($last?->type === EuroAssistErrorType::Unauthorized
            ? ': check EUROASSIST_USERNAME and EUROASSIST_PASSWORD.'
            : '. Check the address with Euro Assist (EUROASSIST_BASE_URL).'));

        if ($last?->type === EuroAssistErrorType::Unauthorized) {
            $this->explainCredentials();
        }

        foreach ($noAnswer as $host) {
            $this->warn("  {$host} did not answer at all: it may only accept known IP addresses. Ask Euro Assist to allow this computer's (and later the server's) public IP address, and to confirm the API address.");
        }

        return null;
    }

    /**
     * Refused username or password: what was read from .env, without showing it (lengths, spaces, lines
     * written twice, characters .env changes inside double quotes).
     */
    private function explainCredentials(): void
    {
        $values = [
            'EUROASSIST_USERNAME' => (string) config('insurance.euroassist.username'),
            'EUROASSIST_PASSWORD' => (string) config('insurance.euroassist.password'),
        ];
        $file = app()->environmentFilePath();
        $lines = is_file($file) ? (file($file, FILE_IGNORE_NEW_LINES) ?: []) : [];

        $this->line('  What the app read from .env (values not shown):');

        foreach ($values as $key => $value) {
            $this->line(sprintf('    %s: %d characters', $key, mb_strlen($value)));

            if ($value !== trim($value)) {
                $this->warn("    {$key} starts or ends with a space: remove it.");
            }

            $written = array_values(array_filter($lines, fn (string $line) => preg_match('/^\s*'.$key.'\s*=/', $line) === 1));

            if (count($written) > 1) {
                $this->warn("    {$key} is written ".count($written).' times in .env: only the first one is used. Delete the extra lines.');
            }

            if ($written !== []) {
                $raw = trim((string) preg_replace('/^\s*'.$key.'\s*=/', '', $written[0]));

                if (preg_match('/^"(.*)"$/s', $raw, $match) === 1 && $match[1] !== $value) {
                    $this->warn("    {$key} contains \\ or \$, which change inside double quotes: write it between single quotes ' ' instead.");
                }
            }
        }

        $this->line('  Try the same username and password on the Swagger page (Login → Try it out → Execute).');
        $this->line('  Refused there too: ask Euro Assist for the API account (the portal account may not work for the API).');
    }

    /**
     * @return array{0: EuroAssistClient, 1: EuroAssistLookups|null}
     */
    private function findLookups(EuroAssistClient $client): array
    {
        $configured = (string) config('insurance.euroassist.policy_path');
        $last = null;

        foreach (array_values(array_unique([$configured, 'Policy', 'api/Policy'])) as $path) {
            $candidate = $client->withAddress($client->baseUrl(), $path);

            try {
                $lookups = $candidate->lookups(fresh: true);
            } catch (EuroAssistException $exception) {
                $last = $exception;
                $this->line("  lookups at /{$path}: <comment>".$exception->type->value.'</comment> — '.$exception->getMessage());

                if (! in_array($exception->type, [EuroAssistErrorType::NotFound, EuroAssistErrorType::InvalidResponse], true)) {
                    break;
                }

                continue;
            }

            if ($path !== $configured) {
                $this->warn("  Set this in .env: EUROASSIST_POLICY_PATH={$path}");
            }

            return [$candidate, $lookups];
        }

        $this->error('Could not read the plans and zones (GET /Policy/getPloiciesLookUps).');

        if ($last?->type === EuroAssistErrorType::Connection) {
            $host = (string) parse_url($client->baseUrl(), PHP_URL_HOST);
            $this->warn("  {$host} accepted the login, then did not answer (each request was tried ".(max(0, (int) config('insurance.euroassist.connect_retries')) + 1).' times):');
            $this->warn('  the connection from this network to their server is unstable. Run this again in a few minutes. If it keeps failing, test the');
            $this->warn("  network with: Test-NetConnection {$host} -Port 443   (TcpTestSucceeded should be True), or try another internet connection.");
        }

        return [$client, null];
    }

    private function showLookups(EuroAssistLookups $lookups): void
    {
        $this->line('Plans: '.$this->items($lookups->plans));
        $this->line('Zones: '.$this->items($lookups->zones));
        $this->line('Policy types: '.$this->items($lookups->policyTypes));
        $this->line('Relationships: '.$this->items($lookups->relationships));
        $this->line('Countries: '.count($lookups->countries));

        $plan = (int) config('insurance.euroassist.plan');

        if ($lookups->plans !== [] && ! isset($lookups->plans[$plan])) {
            $this->problems++;
            $this->warn("  EUROASSIST_PLAN={$plan} is not one of the account's plans".(count($lookups->plans) === 1
                ? ': set EUROASSIST_PLAN='.array_key_first($lookups->plans).' in .env.'
                : ': set one of them in .env (EUROASSIST_PLAN).'));
        } else {
            $this->line("  Plan used: {$plan}".(isset($lookups->plans[$plan]) ? ' ('.$lookups->plans[$plan].')' : ''));
        }

        foreach (TravelZone::cases() as $zone) {
            $id = (int) (config('insurance.euroassist.zones')[$zone->value] ?? 0);
            $known = $lookups->zones === [] || isset($lookups->zones[$id]);
            $this->problems += $known ? 0 : 1;
            $this->line(sprintf(
                '  Zone %s → %d%s%s',
                $zone->value,
                $id,
                isset($lookups->zones[$id]) ? ' ('.$lookups->zones[$id].')' : '',
                $known ? '' : '  <comment>not one of the zones above (EUROASSIST_ZONE_'.strtoupper($zone->value).')</comment>',
            ));
        }

        $this->showMembers($lookups);
        $this->showNationalities($lookups);
    }

    /** How the people travelling with the account holder are sent. */
    private function showMembers(EuroAssistLookups $lookups): void
    {
        $members = [];

        foreach (['spouse' => ['spouse', null], 'son' => ['child', 'male'], 'daughter' => ['child', 'female'], 'father' => ['parent', 'male'], 'mother' => ['parent', 'female']] as $label => [$relationship, $gender]) {
            $id = $lookups->relationshipId($relationship, $gender);
            $members[] = $label.' → '.($id === null ? 'none' : $id.' ('.$lookups->relationships[$id].')');
        }

        $this->line('  Members: '.implode(', ', $members));
        $this->line('  The account holder with spouse and children goes as a family policy; with anyone else (parents, friends) as a group.');
    }

    /** Our nationalities matched to their country list (by name: their ids are their own). */
    private function showNationalities(EuroAssistLookups $lookups): void
    {
        if ($lookups->countries === []) {
            return;
        }

        $found = [];
        $missing = [];

        foreach (Country::codes() as $code) {
            $id = $lookups->countryId($code);
            $id === null ? $missing[] = $code : $found[$code] = $id;
        }

        $default = (string) config('countries.default');
        $this->line(sprintf(
            '  Nationalities: %d of our %d found in their list (%s → %s)',
            count($found),
            count(Country::codes()),
            $default,
            isset($found[$default]) ? $found[$default].' '.$lookups->countries[$found[$default]] : 'not found',
        ));

        if (! isset($found[$default])) {
            $this->problems++;
        }

        if ($missing === []) {
            return;
        }

        $this->warn('  Not found (these customers cannot buy online): '.implode(', ', array_map(
            fn (string $code) => $code.' '.__("countries.{$code}", [], 'en'),
            $missing,
        )));

        $unused = array_values(array_diff_key($lookups->countries, array_flip($found)));
        $this->line('  Their countries not matched to ours ('.count($unused).'): '.implode(', ', array_slice($unused, 0, 80)).(count($unused) > 80 ? ' …' : ''));
    }

    /** The first items of each list as they sent them, and the country entry for our default nationality. */
    private function showRaw(EuroAssistClient $client): void
    {
        try {
            $raw = $client->rawLookups();
        } catch (EuroAssistException $exception) {
            $this->line('  raw lists: <comment>'.$exception->type->value.'</comment> — '.$exception->getMessage());

            return;
        }

        $json = fn (mixed $value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->line('Raw lists: keys '.$json(array_keys($raw)));

        foreach ($raw as $key => $value) {
            if (is_array($value) && array_is_list($value)) {
                $this->line(sprintf('  %s (%d): %s', $key, count($value), $json(array_slice($value, 0, 3))));
            } else {
                $this->line(sprintf('  %s: %s', $key, mb_substr((string) $json($value), 0, 300)));
            }
        }

        $name = mb_strtolower(__('countries.'.config('countries.default'), [], 'en'));
        $entries = array_values(array_filter(
            (array) EuroAssistDraft::pick($raw, ['countries']),
            fn (mixed $item) => is_array($item) && str_contains(mb_strtolower((string) $json($item)), mb_substr($name, 0, 4)),
        ));
        $this->line('  '.ucfirst($name).' in their countries: '.($entries === [] ? 'none' : $json($entries)));
    }

    /** Trip lengths and ages tried when their price list has no price for the first test trip. */
    private const SEARCH_DAYS = [7, 30, 62, 92];

    private const SEARCH_AGES = [25, 45, 65];

    /**
     * One draft for a made-up traveller: shows the premium, currency and fields Euro Assist sends back. When
     * their price list has nothing for it, other zones, trip lengths and ages are tried until one is priced
     * (refused tries create nothing there).
     */
    private function quote(EuroAssistClient $client, EuroAssistLookups $lookups): bool
    {
        if (! $this->confirm('Create ONE draft policy at Euro Assist for a test traveller? It is not published and nothing is owed.', true)) {
            return true;
        }

        $tomorrow = CarbonImmutable::parse(CarbonImmutable::now('Africa/Tripoli')->addDay()->toDateString());
        $searching = false;

        foreach ($this->testTrips() as $zone => $tries) {
            foreach ($tries as $days => $ages) {
                $refused = [];

                foreach ($ages as $age) {
                    try {
                        $input = EuroAssistPolicyInput::make(TravelZone::from($zone), $days, $tomorrow, [
                            new EuroAssistTraveller('TEST', 'TRAVELLER', $tomorrow->subYears($age)->subMonths(2), 'X1234567', 'male', (string) config('countries.default')),
                        ], $lookups);
                    } catch (InvalidArgumentException $exception) {
                        $this->error('No test draft: '.$exception->getMessage());

                        return false;
                    }

                    $trip = sprintf('zone %s (%d) · %d days · age %d', $zone, $input->zone, $days, $age);

                    if (! $searching) {
                        $this->line('Sent: '.json_encode($input->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    }

                    try {
                        $answer = $client->createRaw($input->toArray());
                    } catch (EuroAssistException $exception) {
                        if (! $searching) {
                            $this->error('Draft refused: '.$exception->type->value.' — '.($exception->providerMessage() ?? $exception->getMessage()));
                        }

                        if (! $exception->isNoPrice()) {
                            if ($searching) {
                                $this->error("  {$trip}: ".$exception->type->value.' — '.($exception->providerMessage() ?? $exception->getMessage()));
                            }

                            return false;
                        }

                        if (! $searching) {
                            $this->line('Their price list has no price for this trip. Trying other zones, trip lengths and ages (refused tries create nothing):');
                            $searching = true;
                        } else {
                            $refused[] = $age;
                        }

                        continue;
                    }

                    if ($refused !== []) {
                        $this->line(sprintf('  zone %s (%d) · %d days: no price for ages %s', $zone, $input->zone, $days, implode(', ', $refused)));
                    }

                    if ($searching) {
                        $this->info("  Priced: {$trip}");
                        $this->line('Sent: '.json_encode($input->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    }

                    return $this->showDraft($answer, $trip);
                }

                if ($refused !== []) {
                    $this->line(sprintf('  zone %s (%d) · %d days: no price for ages %s', $zone, $input->zone, $days, implode(', ', $refused)));
                }
            }
        }

        $plan = (int) config('insurance.euroassist.plan');
        $this->error("No price for any of these trips: plan {$plan} has no price list at Euro Assist yet. Ask them to add prices for it (zones, trip lengths, ages).");

        return false;
    }

    /**
     * The first test trip (Europe, 7 days, age 36), then the others: zone => days => ages.
     *
     * @return array<string, array<int, list<int>>>
     */
    private function testTrips(): array
    {
        $trips = [TravelZone::Schengen->value => [7 => [36]]];

        foreach (TravelZone::cases() as $zone) {
            foreach (self::SEARCH_DAYS as $days) {
                $trips[$zone->value][$days] = [...($trips[$zone->value][$days] ?? []), ...self::SEARCH_AGES];
            }
        }

        return $trips;
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    private function showDraft(array $answer, string $trip): bool
    {
        $this->line('Answer: '.json_encode($answer, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $draft = EuroAssistDraft::fromArray($answer);
        } catch (EuroAssistException $exception) {
            $this->error('The app cannot read this answer: '.$exception->getMessage());

            return false;
        }

        $this->info(sprintf(
            'Draft: id %s, number %s, premium %s%s (%s, one adult). Not published.',
            $draft->id,
            $draft->policyNo ?? '—',
            $draft->premium,
            $draft->currency ? ' '.$draft->currency : '',
            $trip,
        ));
        $this->warn('Compare this premium with the price the branch charges for the same trip, and check its currency.');

        return true;
    }

    /**
     * @param  array<int, string>  $items
     */
    private function items(array $items): string
    {
        if ($items === []) {
            return '—';
        }

        return implode(', ', array_map(fn (int $id, string $name) => "{$id} {$name}", array_keys($items), $items));
    }
}
