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

/**
 * Check of the link with Euro Assist: the username and password, the address, and the plans, zones and
 * countries the company's account may use. With --quote, one draft policy is created for a test
 * traveller to show Euro Assist's full answer (premium, currency, number); it is never published.
 */
class EuroAssistCheck extends Command
{
    protected $signature = 'euroassist:check
        {--quote : Also create one DRAFT policy for a test traveller and show Euro Assist\'s answer (never published)}';

    protected $description = 'Check the account and connection to Euro Assist (travel policies)';

    private const OTHER_HOSTS = ['https://travelpolicy-api.euro-assist.com', 'https://travelpolicy.euro-assist.com'];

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

        $this->showLookups($lookups);

        if ($this->option('quote') && ! $this->quote($client)) {
            return self::FAILURE;
        }

        $this->info('All good.');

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

        foreach (array_values(array_unique([$configured, 'Policy', 'api/Policy'])) as $path) {
            $candidate = $client->withAddress($client->baseUrl(), $path);

            try {
                $lookups = $candidate->lookups();
            } catch (EuroAssistException $exception) {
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
            $this->warn("  EUROASSIST_PLAN={$plan} is not one of the plans above.");
        } else {
            $this->line("  Plan used: {$plan}".(isset($lookups->plans[$plan]) ? ' ('.$lookups->plans[$plan].')' : ''));
        }

        foreach (TravelZone::cases() as $zone) {
            $id = (int) (config('insurance.euroassist.zones')[$zone->value] ?? 0);
            $known = $lookups->zones === [] || isset($lookups->zones[$id]);
            $this->line(sprintf(
                '  Zone %s → %d%s%s',
                $zone->value,
                $id,
                isset($lookups->zones[$id]) ? ' ('.$lookups->zones[$id].')' : '',
                $known ? '' : '  <comment>not one of the zones above (EUROASSIST_ZONE_'.strtoupper($zone->value).')</comment>',
            ));
        }

        if ($lookups->countries !== []) {
            $missing = array_values(array_filter(Country::codes(), fn (string $code) => ! isset($lookups->countries[(int) Country::numeric($code)])));
            $this->line('  Our nationalities they do not list: '.($missing === [] ? 'none' : count($missing).' ('.implode(', ', array_slice($missing, 0, 15)).')'));
        }
    }

    /** One draft for a made-up traveller: shows the premium, currency and fields Euro Assist sends back. */
    private function quote(EuroAssistClient $client): bool
    {
        if (! $this->confirm('Create ONE draft policy at Euro Assist for a test traveller? It is not published and nothing is owed.', true)) {
            return true;
        }

        $tomorrow = CarbonImmutable::parse(CarbonImmutable::now('Africa/Tripoli')->addDay()->toDateString());
        $input = EuroAssistPolicyInput::make(TravelZone::Schengen, 7, $tomorrow, [
            new EuroAssistTraveller('TEST', 'TRAVELLER', CarbonImmutable::parse('1990-01-01'), 'X1234567', 'male', (string) config('countries.default')),
        ]);

        $this->line('Sent: '.json_encode($input->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $answer = $client->createRaw($input->toArray());
        } catch (EuroAssistException $exception) {
            $this->error('Draft refused: '.$exception->type->value.' — '.($exception->providerMessage() ?? $exception->getMessage()));

            return false;
        }

        $this->line('Answer: '.json_encode($answer, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $draft = EuroAssistDraft::fromArray($answer);
        } catch (EuroAssistException $exception) {
            $this->error('The app cannot read this answer: '.$exception->getMessage());

            return false;
        }

        $this->info(sprintf(
            'Draft: id %s, number %s, premium %s%s (7 days, Schengen zone, one adult). Not published.',
            $draft->id,
            $draft->policyNo ?? '—',
            $draft->premium,
            $draft->currency ? ' '.$draft->currency : '',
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
