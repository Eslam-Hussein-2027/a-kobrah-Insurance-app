<?php

namespace App\Console\Commands;

use App\Services\Regulator\RegulatorMode;
use App\Services\Travel\EuroAssistMode;
use Illuminate\Console\Command;
use Throwable;

/**
 * Pre-launch check of the production settings (.env). Run it on the server before going live and after
 * every change of .env: it fails (exit code 1) on anything unsafe, and warns about what is risky.
 * It only reads settings; secrets are never printed.
 */
class SecurityCheck extends Command
{
    protected $signature = 'security:check';

    protected $description = 'Check the production settings (.env) for anything unsafe before going live';

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $this->line('Environment: <info>'.app()->environment().'</info>');
        $this->newLine();

        $this->section('Application');
        $this->must(app()->isProduction(), 'APP_ENV is production', 'APP_ENV must be "production" on the live server');
        $this->must(! config('app.debug'), 'APP_DEBUG is off', 'APP_DEBUG=true shows internal errors to anyone: set APP_DEBUG=false');
        $this->must(filled(config('app.key')), 'APP_KEY is set', 'APP_KEY is empty: run php artisan key:generate');
        $this->must(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL uses https', 'APP_URL must start with https://');
        $this->should(config('logging.channels.'.config('logging.default').'.level', 'debug') !== 'debug'
            && ! in_array('debug', array_map(
                fn ($channel) => config("logging.channels.{$channel}.level"),
                (array) config('logging.channels.stack.channels', []),
            ), true), 'LOG_LEVEL is not debug', 'LOG_LEVEL=debug writes too much detail: use warning or error');

        $this->section('Sign-in and SMS');
        $this->must(blank(config('insurance.otp.fixed_code')), 'No fixed SMS code', 'OTP_FIXED_CODE must be empty');
        $this->must((bool) config('insurance.auth.verify_phone_on_register'), 'Phone confirmed by SMS at sign-up', 'AUTH_VERIFY_PHONE must be true');
        $this->must(config('insurance.sms.driver') === 'resala', 'Real SMS provider', 'SMS_DRIVER must be resala (codes are only written to the log otherwise)');
        $this->must(! config('insurance.sms.resala.test'), 'SMS test mode off', 'RESALA_TEST must be false');
        $this->must(filled(config('insurance.sms.resala.api_key')), 'Resala key set', 'RESALA_API_KEY is empty');
        $this->must((int) config('insurance.auth.staff_token_hours') <= 24, 'Dashboard sign-in expires within a day', 'AUTH_STAFF_TOKEN_HOURS is longer than 24');
        $this->must((bool) config('insurance.auth.staff_two_factor'), 'Dashboard sign-in needs an SMS code', 'AUTH_STAFF_TWO_FACTOR must be true');
        $this->must((int) config('hashing.bcrypt.rounds', 12) >= 12, 'Passwords hashed with bcrypt, 12+ rounds', 'BCRYPT_ROUNDS must be 12 or more');

        $this->section('Payments');
        $gateway = (string) config('payments.default');
        $this->must($gateway !== 'simulator', 'Real payment gateway', 'PAYMENT_GATEWAY=simulator: payments would be fake');
        $this->must(! config('payments.gateways.simulator.enabled'), 'Payment simulator off', 'PAYMENT_SIMULATOR_ENABLED must be false');
        if ($gateway === 'dpay') {
            $this->must(! config('payments.gateways.dpay.sandbox'), 'DPAY live (not sandbox)', 'DPAY_SANDBOX must be false');
            $this->must(filled(config('payments.gateways.dpay.token')), 'DPAY token set', 'DPAY_API_TOKEN is empty');
            $this->must(filled(config('payments.gateways.dpay.webhook_secret')), 'DPAY webhook secret set', 'DPAY_WEBHOOK_SECRET is empty: payment notifications cannot be verified');
        }

        $this->section('Browser access');
        $origins = (array) config('cors.allowed_origins', []);
        $this->must($origins !== [] && ! in_array('*', $origins, true), 'CORS limited to listed sites', 'CORS_ALLOWED_ORIGINS must list the dashboard and web app addresses (no *)');
        $this->must(collect($origins)->every(fn ($origin) => str_starts_with((string) $origin, 'https://')), 'CORS sites use https', 'Every CORS_ALLOWED_ORIGINS entry must start with https://');
        $this->must((bool) config('session.secure'), 'Cookies sent over HTTPS only', 'SESSION_SECURE_COOKIE must be true');
        $this->must((bool) config('session.http_only'), 'Cookies hidden from scripts', 'SESSION_HTTP_ONLY must be true');

        $this->section('Policies and the Insurance Supervisory Authority');
        $this->must(filled(config('insurance.verification_secret')), 'QR verification secret set', 'POLICY_VERIFICATION_SECRET is empty (falls back to APP_KEY)');
        $mode = $this->regulatorMode();
        if ($mode?->usesAuthority()) {
            $this->must(filled(config('insurance.regulator.api_key')), 'Authority API key set', 'REGULATOR_API_KEY is empty');
            $this->must(str_starts_with((string) config('insurance.regulator.base_url'), 'https://'), 'Authority reached over https', 'REGULATOR_BASE_URL must use https');
        }
        $this->should($mode === RegulatorMode::Live, 'Policies issued at the authority (REGULATOR_MODE=live)', 'REGULATOR_MODE is not live: policies are not issued at the authority');

        $euroAssist = EuroAssistMode::tryFrom(strtolower(trim((string) config('insurance.euroassist.mode', 'off'))));
        $this->must($euroAssist !== null, 'Travel link mode valid', 'EUROASSIST_MODE is not off or live');
        if ($euroAssist === EuroAssistMode::Live) {
            $this->must(
                filled(config('insurance.euroassist.username')) && filled(config('insurance.euroassist.password')),
                'Euro Assist account set',
                'EUROASSIST_USERNAME / EUROASSIST_PASSWORD are empty',
            );
            $this->must(str_starts_with((string) config('insurance.euroassist.base_url'), 'https://'), 'Euro Assist reached over https', 'EUROASSIST_BASE_URL must use https');
        }

        $this->section('Data');
        $connection = (string) config('database.default');
        $this->should($connection !== 'sqlite', 'Database server (not a SQLite file)', 'DB_CONNECTION=sqlite: use MySQL/MariaDB on the server');
        if ($connection !== 'sqlite') {
            $this->must(filled(config("database.connections.{$connection}.password")), 'Database password set', 'DB_PASSWORD is empty');
            $this->must(config("database.connections.{$connection}.username") !== 'root', 'Database user is not root', 'DB_USERNAME=root: create a user with rights on this database only');
        }
        $this->must(config('insurance.uploads.disk') !== 'public' && config('insurance.policy.pdf_disk') !== 'public', 'Customer files on a private disk', 'UPLOADS_DISK / POLICY_PDF_DISK must not be "public"');
        $this->should(config('queue.default') !== 'sync', 'Background jobs on a queue', 'QUEUE_CONNECTION=sync: run a queue worker (database or redis)');
        $this->should($this->envFileIsPrivate(), '.env readable by its owner only', '.env can be read by other users on the server: chmod 600 .env');
        $this->must($this->publicFolderIsClean(), 'Nothing sensitive in public/', 'public/ contains files that should not be served (see above)');

        $this->newLine();
        if ($this->failures > 0) {
            $this->error("{$this->failures} problem(s) must be fixed before going live; {$this->warnings} warning(s).");

            return self::FAILURE;
        }

        $this->info("Ready: no problems; {$this->warnings} warning(s).");

        return self::SUCCESS;
    }

    private function section(string $title): void
    {
        $this->newLine();
        $this->line("<comment>{$title}</comment>");
    }

    private function must(bool $ok, string $good, string $bad): void
    {
        if ($ok) {
            $this->line("  <info>[OK]</info>   {$good}");

            return;
        }

        $this->failures++;
        $this->line("  <error>[FAIL]</error> {$bad}");
    }

    private function should(bool $ok, string $good, string $bad): void
    {
        if ($ok) {
            $this->line("  <info>[OK]</info>   {$good}");

            return;
        }

        $this->warnings++;
        $this->line("  <comment>[WARN]</comment> {$bad}");
    }

    private function regulatorMode(): ?RegulatorMode
    {
        try {
            return RegulatorMode::current();
        } catch (Throwable) {
            $this->must(false, '', 'REGULATOR_MODE is not off, inquiry or live');

            return null;
        }
    }

    private function envFileIsPrivate(): bool
    {
        $path = base_path('.env');

        if (! is_file($path) || PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        return (fileperms($path) & 0o077) === 0;
    }

    /** Files that must never be downloadable from the web root. */
    private function publicFolderIsClean(): bool
    {
        $found = collect(glob(public_path('{,.}*'), GLOB_BRACE) ?: [])
            ->map(fn (string $path) => basename($path))
            ->filter(fn (string $name) => preg_match('/^(\.env.*|\.git|.*\.(sql|sqlite|zip|tar|gz|bak|log|key|pem)|phpinfo\.php|info\.php|adminer.*\.php)$/i', $name) === 1)
            ->values();

        foreach ($found as $name) {
            $this->line("         - public/{$name}");
        }

        return $found->isEmpty();
    }
}
