<?php

namespace App\Console\Commands;

use App\Enums\PolicyStatus;
use App\Enums\RegulatorStatus;
use App\Models\Policy;
use App\Services\Regulator\RegulatorIssuer;
use Illuminate\Console\Command;

/**
 * Safety net for live issuing: paid policies still waiting for the authority (not sent, or sent without
 * an answer) are tried again. Refused ones wait for an admin.
 */
class RegulatorIssuePending extends Command
{
    protected $signature = 'regulator:issue-pending {--limit=50}';

    protected $description = 'Retry issuing paid policies at the Insurance Supervisory Authority';

    public function handle(RegulatorIssuer $issuer): int
    {
        $policies = Policy::query()
            ->where('status', PolicyStatus::Issuing)
            ->whereIn('regulator_status', [RegulatorStatus::Pending, RegulatorStatus::Unknown])
            // Leave fresh attempts to the request or job that is handling them.
            ->where(fn ($query) => $query
                ->whereNull('regulator_attempted_at')
                ->orWhere('regulator_attempted_at', '<', now()->subMinutes(3)))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($policies as $policy) {
            $result = $issuer->issue($policy);
            $this->line(sprintf('#%d %s → %s', $policy->id, $policy->policy_no, $result->regulator_status?->value ?? '-'));
        }

        $this->info($policies->count().' checked.');

        return self::SUCCESS;
    }
}
