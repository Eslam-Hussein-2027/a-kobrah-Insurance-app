<?php

namespace App\Jobs;

use App\Models\Policy;
use App\Services\Travel\EuroAssistIssuer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Retry publishing a paid travel policy at Euro Assist when the first attempt (right after payment) got
 * no answer. The scheduled `euroassist:publish-pending` command is the safety net.
 */
class PublishEuroAssistPolicy implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 1800];

    public function __construct(public readonly int $policyId) {}

    public function handle(EuroAssistIssuer $issuer): void
    {
        $policy = Policy::query()->find($this->policyId);

        if ($policy === null || ! $policy->isIssuing()) {
            return;
        }

        $policy = $issuer->publish($policy);

        if ($policy->isIssuing() && $issuer->retriesByItself($policy)) {
            $this->release($this->backoff[min($this->attempts() - 1, count($this->backoff) - 1)]);
        }
    }
}
