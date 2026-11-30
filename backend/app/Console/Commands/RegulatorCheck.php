<?php

namespace App\Console\Commands;

use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\Lisa\LisaVehicleType;
use App\Services\Regulator\RegulatorMode;
use Illuminate\Console\Command;

/**
 * Read-only check of the link with the Insurance Supervisory Authority: the API key, the company's pool
 * and the vehicle classes. Reserves and changes nothing (no policy is created).
 */
class RegulatorCheck extends Command
{
    protected $signature = 'regulator:check';

    protected $description = 'Check the API key and connection to the Insurance Supervisory Authority (read-only)';

    public function handle(LisaClient $client): int
    {
        $mode = RegulatorMode::current();
        $this->line('Mode: <info>'.$mode->value.'</info>  ('.match ($mode) {
            RegulatorMode::Off => 'not linked',
            RegulatorMode::Inquiry => 'official prices, policies issued here',
            RegulatorMode::Live => 'paid policies are issued at the authority',
        }.')');
        $this->line('Server: '.config('insurance.regulator.base_url'));

        if ($mode->liveBlockedByTestPayments()) {
            $this->warn('Payments are in test mode (simulator / DPAY sandbox): policies are NOT issued at the authority.');
        }

        if (! $client->isConfigured()) {
            $this->error('REGULATOR_API_KEY is not set in .env');

            return self::FAILURE;
        }

        try {
            $stats = $client->serialStats();
            $this->info('API key: accepted');
            $this->line(sprintf(
                'Policy codes: %d available of %d (active %d, cancelled %d)',
                $stats->unused,
                $stats->total,
                $stats->active,
                $stats->cancelled,
            ));

            $types = $client->vehicleTypes();
            $this->line('Vehicle types: '.count($types));

            foreach (array_slice($types, 0, 12) as $type) {
                /** @var LisaVehicleType $type */
                $this->line(sprintf('  %2d  %s%s', $type->number, $type->name, $type->deactivated ? '  (inactive)' : ''));
            }
        } catch (LisaException $exception) {
            $this->error('Failed: '.$exception->type->value.' — '.($exception->regulatorMessage() ?? $exception->getMessage()));

            return self::FAILURE;
        }

        $this->info('All good.');

        return self::SUCCESS;
    }
}
