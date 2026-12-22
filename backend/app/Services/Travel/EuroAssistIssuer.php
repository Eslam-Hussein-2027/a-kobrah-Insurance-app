<?php

namespace App\Services\Travel;

use App\Enums\EuroAssistStatus;
use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Exceptions\BusinessRuleException;
use App\Jobs\PublishEuroAssistPolicy;
use App\Models\Policy;
use App\Models\PolicyTraveller;
use App\Services\Policy\PolicyPdfService;
use App\Services\Travel\EuroAssist\EuroAssistClient;
use App\Services\Travel\EuroAssist\EuroAssistDraft;
use App\Services\Travel\EuroAssist\EuroAssistException;
use App\Services\Travel\EuroAssist\EuroAssistPolicyInput;
use App\Services\Travel\EuroAssist\EuroAssistTraveller;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Publishes paid travel policies at Euro Assist (live mode).
 *
 *   price asked → draft there (TravelPricing) → paid → ISSUING (euroassist_status pending)
 *               → PUT Publish Policy/{id}/true → ACTIVE with Euro Assist's number and certificate
 *
 * Publishing the same draft twice changes nothing there, so an attempt without a clear answer is simply
 * tried again (queue, then the scheduled euroassist:publish-pending). When the trip should already have
 * started by the time it is paid, a new draft from today is created first (same length of stay), so the
 * cover never starts in the past. Refusals stop at "failed" until an admin retries or refunds.
 */
class EuroAssistIssuer
{
    public function __construct(
        private readonly EuroAssistClient $client,
        private readonly PolicyPdfService $pdf,
    ) {}

    /** Paid travel policies are published at Euro Assist in live mode (not while payments are a test). */
    public static function shouldPublish(Policy $policy): bool
    {
        return $policy->isTravel() && EuroAssistMode::current()->publishes();
    }

    /**
     * Right after payment: try at once, and leave a retry on the queue if Euro Assist did not answer.
     * Never throws: the payment is already recorded.
     */
    public function publishAfterPayment(int $policyId): void
    {
        try {
            $policy = $this->publish(Policy::query()->findOrFail($policyId));

            if ($policy->isIssuing() && $this->retriesByItself($policy)) {
                PublishEuroAssistPolicy::dispatch($policyId)->delay(now()->addMinute());
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** One attempt. A per-policy lock lets only one through at a time. */
    public function publish(Policy $policy): Policy
    {
        $lock = Cache::lock('euroassist:publish:'.$policy->id, (int) config('insurance.euroassist.timeout_seconds') * 3 + 30);

        if (! $lock->get()) {
            return $policy->refresh();
        }

        try {
            return $this->attempt($policy->refresh());
        } finally {
            $lock->release();
        }
    }

    /** Pending attempts are retried by the queue and the scheduler; refusals wait for an admin. */
    public function retriesByItself(Policy $policy): bool
    {
        return $policy->euroassist_status === EuroAssistStatus::Pending;
    }

    /** Admin: try again after fixing what Euro Assist refused. */
    public function retry(Policy $policy): Policy
    {
        if (! $policy->isIssuing() || ! $policy->isTravel()) {
            throw new BusinessRuleException(__('messages.euroassist.not_issuing'));
        }

        if ($policy->euroassist_status === EuroAssistStatus::Failed) {
            $policy->forceFill(['euroassist_status' => EuroAssistStatus::Pending])->save();
        }

        return $this->publish($policy);
    }

    /** Admin: give up on a paid policy Euro Assist refused, and mark the payment for refund. */
    public function refund(Policy $policy): Policy
    {
        if (! $policy->isIssuing() || ! $policy->isTravel()) {
            throw new BusinessRuleException(__('messages.euroassist.not_issuing'));
        }

        return DB::transaction(function () use ($policy) {
            $policy->forceFill(['status' => PolicyStatus::Cancelled])->save();
            $policy->payments()->where('status', PaymentStatus::Paid)->update(['requires_refund' => true]);

            Log::info('Euro Assist: unpublished travel policy cancelled for refund', ['policy_id' => $policy->id]);

            return $policy;
        });
    }

    // ------------------------------------------------------------------ Publishing

    private function attempt(Policy $policy): Policy
    {
        if (! $policy->isIssuing() || $policy->euroassist_status !== EuroAssistStatus::Pending) {
            return $policy;
        }

        $policy->forceFill([
            'euroassist_attempts' => $policy->euroassist_attempts + 1,
            'euroassist_attempted_at' => now(),
        ])->save();

        try {
            $draftId = $this->currentDraft($policy);
            $answer = $this->client->publish($draftId);
        } catch (EuroAssistException $exception) {
            return $this->recordFailure($policy, $exception);
        } catch (InvalidArgumentException $exception) {
            // Data Euro Assist cannot take (e.g. a missing gender): someone has to complete it first.
            Log::error('Euro Assist: paid travel policy cannot be sent', ['policy_id' => $policy->id, 'reason' => $exception->getMessage()]);

            $policy->forceFill([
                'euroassist_status' => EuroAssistStatus::Failed,
                'euroassist_error' => $exception->getMessage(),
            ])->save();

            return $policy;
        }

        $number = EuroAssistDraft::pick($answer, ['policyNo', 'policyNumber', 'policy_no', 'certificateNo']);

        return $this->complete($policy, is_scalar($number) && trim((string) $number) !== '' ? trim((string) $number) : null);
    }

    /**
     * The draft to publish: the one priced for the customer, or a new one when there is none (priced
     * before the link was on) or the trip should already have started.
     *
     * @throws EuroAssistException
     */
    private function currentDraft(Policy $policy): string
    {
        $today = CarbonImmutable::parse(CarbonImmutable::now('Africa/Tripoli')->toDateString());
        $startPassed = $policy->start_date->toDateString() < $today->toDateString();

        if ($policy->euroassist_policy_id !== null && ! $startPassed) {
            return $policy->euroassist_policy_id;
        }

        if ($startPassed) {
            $policy->forceFill([
                'start_date' => $today,
                'end_date' => $today->addDays((int) $policy->travel_days - 1),
            ]);
        }

        $policy->loadMissing('travellers.insuredPerson');
        $input = EuroAssistPolicyInput::make(
            $policy->travel_zone,
            (int) $policy->travel_days,
            CarbonImmutable::parse($policy->start_date->toDateString()),
            $policy->travellers->map(fn (PolicyTraveller $traveller) => EuroAssistTraveller::fromSnapshot($traveller))->values()->all(),
            $this->client->lookups(),
        );

        $draft = $this->client->createDraft($input);

        $policy->forceFill([
            'euroassist_policy_id' => $draft->id,
            'euroassist_policy_no' => $draft->policyNo,
            'pricing_snapshot' => [
                ...(array) $policy->pricing_snapshot,
                'euroassist_policy_id' => $draft->id,
                // Kept for the record; the customer already paid the price they were shown.
                'euroassist_premium_at_publish' => $draft->premium,
            ],
        ])->save();

        Log::info('Euro Assist: new draft created at publish time', [
            'policy_id' => $policy->id,
            'euroassist_policy_id' => $draft->id,
            'start_moved' => $startPassed,
        ]);

        return $draft->id;
    }

    /** Published there: activate ours, keep their number, and save their certificate. */
    private function complete(Policy $policy, ?string $number): Policy
    {
        $policy->forceFill([
            'euroassist_status' => EuroAssistStatus::Published,
            'euroassist_policy_no' => $number ?? $policy->euroassist_policy_no,
            'euroassist_error' => null,
            'status' => PolicyStatus::Active,
            ...$policy->issuanceTimes(),
            'pdf_path' => null,
        ])->save();

        Log::info('Euro Assist: travel policy published', [
            'policy_id' => $policy->id,
            'euroassist_policy_id' => $policy->euroassist_policy_id,
            'euroassist_policy_no' => $policy->euroassist_policy_no,
        ]);

        try {
            $this->pdf->storeEuroAssist($policy);
        } catch (Throwable $exception) {
            Log::warning('Euro Assist: certificate not saved yet; it will be fetched again on download', [
                'policy_id' => $policy->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return $policy;
    }

    private function recordFailure(Policy $policy, EuroAssistException $exception): Policy
    {
        $status = $exception->isTemporary() ? EuroAssistStatus::Pending : EuroAssistStatus::Failed;

        Log::log($status === EuroAssistStatus::Failed ? 'error' : 'warning', 'Euro Assist: publishing a paid travel policy failed', [
            'policy_id' => $policy->id,
            'type' => $exception->type->value,
            'error' => $exception->getMessage(),
        ]);

        $policy->forceFill([
            'euroassist_status' => $status,
            'euroassist_error' => mb_substr($exception->providerMessage() ?? $exception->getMessage(), 0, 2000),
        ])->save();

        return $policy;
    }
}
