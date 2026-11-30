<?php

namespace App\Services\Regulator;

use App\Exceptions\BusinessRuleException;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\Lisa\LisaSerialStats;
use Illuminate\Support\Facades\Cache;

/**
 * The company's pool of policy codes at the authority: each live issue uses one.
 */
class RegulatorPool
{
    private const KEY = 'regulator:pool:stats';

    public function __construct(private readonly LisaClient $client) {}

    /** Counters cached for a few minutes; null when the authority cannot be asked. */
    public function stats(bool $fresh = false): ?LisaSerialStats
    {
        if ($fresh) {
            Cache::forget(self::KEY);
        }

        try {
            return Cache::remember(self::KEY, now()->addMinutes(5), fn () => $this->client->serialStats());
        } catch (LisaException $exception) {
            RegulatorErrors::report($exception);

            return null;
        }
    }

    /**
     * Live mode: stop selling before payment when no code is left (the authority would refuse to issue).
     * When the counters cannot be read, selling goes on; issuing will say so if the pool is empty.
     */
    public function assertCanIssue(): void
    {
        if (! RegulatorMode::current()->issuesAtAuthority()) {
            return;
        }

        $stats = $this->stats();

        if ($stats !== null && $stats->unused <= 0) {
            throw new BusinessRuleException(__('messages.regulator.pool_empty'), 503);
        }
    }
}
