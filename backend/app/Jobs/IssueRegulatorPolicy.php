<?php

namespace App\Jobs;

use App\Models\Policy;
use App\Services\Regulator\RegulatorIssuer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Retry issuing a paid policy at the authority when the first attempt (right after payment) got no
 * answer or was rate-limited. The scheduled `regulator:issue-pending` command is the safety net.
 */
class IssueRegulatorPolicy implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 1800];

    public function __construct(public readonly int $policyId) {}

    public function handle(RegulatorIssuer $issuer): void
    {
        $policy = Policy::query()->find($this->policyId);

        if ($policy === null || ! $policy->isIssuing()) {
            return;
        }

        $policy = $issuer->issue($policy);

        // Still waiting on the authority: let the queue try again later.
        if ($policy->isIssuing() && $issuer->retriesByItself($policy)) {
            $this->release($this->backoff[min($this->attempts() - 1, count($this->backoff) - 1)]);
        }
    }
}
