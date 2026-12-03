<?php

namespace App\Console\Commands;

use App\Enums\EuroAssistStatus;
use App\Enums\PolicyStatus;
use App\Models\Policy;
use App\Services\Travel\EuroAssistIssuer;
use Illuminate\Console\Command;

/**
 * Safety net for the Euro Assist link: paid travel policies not published yet (no answer, or Euro Assist
 * was down) are tried again. Refused ones wait for an admin.
 */
class EuroAssistPublishPending extends Command
{
    protected $signature = 'euroassist:publish-pending {--limit=50}';

    protected $description = 'Retry publishing paid travel policies at Euro Assist';

    public function handle(EuroAssistIssuer $issuer): int
    {
        $policies = Policy::query()
            ->where('status', PolicyStatus::Issuing)
            ->where('euroassist_status', EuroAssistStatus::Pending)
            // Leave fresh attempts to the request or job that is handling them.
            ->where(fn ($query) => $query
                ->whereNull('euroassist_attempted_at')
                ->orWhere('euroassist_attempted_at', '<', now()->subMinutes(3)))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($policies as $policy) {
            $result = $issuer->publish($policy);
            $this->line(sprintf('#%d %s → %s', $policy->id, $policy->policy_no, $result->euroassist_status?->value ?? '-'));
        }

        $this->info($policies->count().' checked.');

        return self::SUCCESS;
    }
}
