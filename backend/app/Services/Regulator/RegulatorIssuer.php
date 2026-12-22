<?php

namespace App\Services\Regulator;

use App\Enums\InsuranceProduct;
use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Enums\RegulatorStatus;
use App\Exceptions\BusinessRuleException;
use App\Jobs\IssueRegulatorPolicy;
use App\Models\Policy;
use App\Models\User;
use App\Services\Policy\PolicyPdfService;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaErrorType;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\Lisa\LisaPolicySummary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Issues paid compulsory motor policies at the Insurance Supervisory Authority (live mode).
 *
 *   paid → ISSUING (regulator_status pending) → POST /create → ACTIVE with the official number and PDF
 *
 * POST /create allocates a code from the company's pool, so it is never sent twice blindly: the attempt
 * is recorded as "unknown" before sending, and an attempt without a clear answer is first looked up at
 * the authority (GET /policies by plate and start date). Refusals (data, tariff, empty pool, key) stop
 * at "failed" until an admin fixes the cause and retries, or cancels and refunds.
 */
class RegulatorIssuer
{
    public function __construct(
        private readonly LisaClient $client,
        private readonly RegulatorPolicyInput $inputs,
        private readonly PolicyPdfService $pdf,
    ) {}

    /** Compulsory motor cover is issued at the authority in live mode. */
    public static function shouldIssue(Policy $policy): bool
    {
        return RegulatorMode::current()->issuesAtAuthority()
            && $policy->product === InsuranceProduct::Motor
            && (bool) $policy->coverageType?->is_mandatory;
    }

    /**
     * Right after payment: try at once, and leave a retry on the queue if the authority did not answer.
     * Never throws: the payment is already recorded.
     */
    public function issueAfterPayment(int $policyId): void
    {
        try {
            $policy = $this->issue(Policy::query()->findOrFail($policyId));

            if ($policy->isIssuing() && $this->retriesByItself($policy)) {
                IssueRegulatorPolicy::dispatch($policyId)->delay(now()->addMinute());
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * One attempt (or a look-up of an earlier unanswered one). Safe to call from several places at
     * once: a per-policy lock lets only one through.
     */
    public function issue(Policy $policy): Policy
    {
        $lock = Cache::lock('regulator:issue:'.$policy->id, (int) config('insurance.regulator.issue_timeout_seconds') + 60);

        if (! $lock->get()) {
            return $policy->refresh();
        }

        try {
            return $this->attempt($policy->refresh());
        } finally {
            $lock->release();
        }
    }

    /** Admin: try again after fixing what the authority refused (or to check an unanswered attempt). */
    public function retry(Policy $policy): Policy
    {
        if (! $policy->isIssuing()) {
            throw new BusinessRuleException(__('messages.regulator.not_issuing'));
        }

        if ($policy->regulator_status === RegulatorStatus::Failed) {
            $policy->forceFill(['regulator_status' => RegulatorStatus::Pending])->save();
        }

        return $this->issue($policy);
    }

    /** Pending or unknown attempts are retried by the queue / scheduler; refusals wait for an admin. */
    public function retriesByItself(Policy $policy): bool
    {
        return in_array($policy->regulator_status, [RegulatorStatus::Pending, RegulatorStatus::Unknown], true);
    }

    /**
     * Admin: cancel an issued policy at the authority, within its grace period (24 h from issuing).
     * The code stays used; the customer's payment is marked for refund.
     */
    public function cancel(Policy $policy, User $admin, string $reason): Policy
    {
        if (! $policy->isActive() || ! $policy->isIssuedByRegulator()) {
            throw new BusinessRuleException(__('messages.regulator.cancel_not_allowed'));
        }

        $hours = (int) config('insurance.regulator.cancel_grace_hours');

        if ($policy->issued_at === null || $policy->issued_at->addHours($hours)->isPast()) {
            throw new BusinessRuleException(__('messages.regulator.cancel_grace_over', ['hours' => $hours]));
        }

        try {
            $this->client->cancel((string) $policy->regulator_policy_id, $reason);
        } catch (LisaException $exception) {
            // Already cancelled there (failure code 2): bring our record in line.
            if ($exception->failureCode !== 2) {
                if ($exception->failureCode === 3) {
                    throw new BusinessRuleException(__('messages.regulator.cancel_grace_over', ['hours' => $hours]));
                }

                throw RegulatorErrors::forCustomer($exception);
            }
        }

        Log::info('Regulator: policy cancelled at the authority', [
            'policy_id' => $policy->id,
            'regulator_policy_no' => $policy->regulator_policy_no,
            'admin_id' => $admin->id,
        ]);

        return $this->closeWithRefund($policy, RegulatorStatus::Cancelled);
    }

    /**
     * Admin: give up on a paid policy the authority refused (or that was never sent) and refund it.
     * Not allowed while an attempt is unanswered: it may exist there.
     */
    public function abandon(Policy $policy): Policy
    {
        if (! $policy->isIssuing()) {
            throw new BusinessRuleException(__('messages.regulator.not_issuing'));
        }

        if ($policy->regulator_status === RegulatorStatus::Unknown) {
            throw new BusinessRuleException(__('messages.regulator.unknown_outcome'));
        }

        return $this->closeWithRefund($policy, $policy->regulator_status ?? RegulatorStatus::Pending);
    }

    // ------------------------------------------------------------------ Issuing

    private function attempt(Policy $policy): Policy
    {
        if (! $policy->isIssuing() || $policy->regulator_status === RegulatorStatus::Failed) {
            return $policy;
        }

        $policy->loadMissing(['user', 'vehicle', 'coverageType']);

        // The previous attempt got no answer: it may have been issued. Look before sending again.
        if ($policy->regulator_status === RegulatorStatus::Unknown) {
            try {
                $found = $this->findAtAuthority($policy);
            } catch (LisaException $exception) {
                return $this->recordFailure($policy, $exception, stillUnknown: true);
            }

            if ($found !== null) {
                return $this->complete($policy, $found->id, $found->policyNo, null);
            }
        }

        $this->moveStartIfTooEarly($policy);

        try {
            $input = $this->inputs->forPolicy($policy->user, $policy->vehicle, $policy->start_date, $policy->end_date);
        } catch (InvalidArgumentException $exception) {
            // Missing class or national ID: someone has to complete the data first.
            $policy->forceFill([
                'regulator_status' => RegulatorStatus::Failed,
                'regulator_error' => $exception->getMessage(),
            ])->save();

            Log::error('Regulator: paid policy cannot be sent', ['policy_id' => $policy->id, 'reason' => $exception->getMessage()]);

            return $policy;
        }

        // Written before sending: if this process dies or times out, the next attempt looks it up first.
        $policy->forceFill([
            'regulator_status' => RegulatorStatus::Unknown,
            'regulator_attempts' => $policy->regulator_attempts + 1,
            'regulator_attempted_at' => now(),
            'regulator_error' => null,
        ])->save();

        try {
            $issued = $this->client->create($input);
        } catch (LisaException $exception) {
            return $this->recordFailure($policy, $exception);
        }

        return $this->complete($policy, $issued->policyId, $issued->policyNo, $issued->pdfUrl);
    }

    /**
     * The authority has the policy: keep its id and number, activate ours, and save its PDF.
     * The PDF is fetched again later (reprint) if this download fails.
     */
    private function complete(Policy $policy, string $regulatorId, string $regulatorNo, ?string $pdfUrl): Policy
    {
        $policy->forceFill([
            'regulator_policy_id' => $regulatorId,
            'regulator_policy_no' => $regulatorNo,
            'regulator_status' => RegulatorStatus::Issued,
            'regulator_error' => null,
            'status' => PolicyStatus::Active,
            ...$policy->issuanceTimes(),
            'pdf_path' => null,
        ])->save();

        Log::info('Regulator: policy issued', ['policy_id' => $policy->id, 'regulator_policy_no' => $regulatorNo]);

        try {
            $this->pdf->storeOfficial($policy, $pdfUrl);
        } catch (Throwable $exception) {
            Log::warning('Regulator: official PDF not saved yet; it will be fetched again on download', [
                'policy_id' => $policy->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return $policy;
    }

    private function recordFailure(Policy $policy, LisaException $exception, bool $stillUnknown = false): Policy
    {
        RegulatorErrors::report($exception, ['policy_id' => $policy->id]);

        $status = match (true) {
            $stillUnknown || $exception->outcomeUnknown() => RegulatorStatus::Unknown,
            // Nothing was created; the queue tries again after the wait.
            $exception->type === LisaErrorType::RateLimited => RegulatorStatus::Pending,
            default => RegulatorStatus::Failed,
        };

        if ($status === RegulatorStatus::Failed) {
            Log::error('Regulator: paid policy refused by the authority', [
                'policy_id' => $policy->id,
                'type' => $exception->type->value,
                'message' => $exception->regulatorMessage() ?? $exception->getMessage(),
            ]);
        }

        $policy->forceFill([
            'regulator_status' => $status,
            'regulator_error' => mb_substr($exception->regulatorMessage() ?? $exception->getMessage(), 0, 2000),
        ])->save();

        return $policy;
    }

    /**
     * An unanswered attempt: the authority's policy for the same plate and start date, if it was saved.
     */
    private function findAtAuthority(Policy $policy): ?LisaPolicySummary
    {
        $since = ($policy->regulator_attempted_at ?? $policy->created_at ?? now())->subDay();
        $plate = self::plateKey($policy->vehicle->plate_no);
        $start = $policy->start_date->toDateString();

        $page = $this->client->policies(1, 50, $policy->vehicle->plate_no, $since);

        foreach ($page->items as $item) {
            if (! $item->isCancelled()
                && $item->plateNo !== null && self::plateKey($item->plateNo) === $plate
                && $item->fromNoonOf?->toDateString() === $start
                && $item->id !== '' && $item->policyNo !== '') {
                return $item;
            }
        }

        return null;
    }

    /**
     * The authority accepts cover from tomorrow at the earliest. A policy paid on (or after) its chosen
     * start day starts tomorrow instead, for its full term.
     */
    private function moveStartIfTooEarly(Policy $policy): void
    {
        $earliest = RegulatorPolicyInput::earliestStart();

        if ($policy->start_date->toDateString() >= $earliest->toDateString()) {
            return;
        }

        $start = CarbonImmutable::parse($earliest->toDateString());

        $policy->forceFill([
            'start_date' => $start,
            'end_date' => $start->addMonthsNoOverflow((int) config('insurance.policy.duration_months')),
        ])->save();
    }

    private function closeWithRefund(Policy $policy, RegulatorStatus $regulatorStatus): Policy
    {
        return DB::transaction(function () use ($policy, $regulatorStatus) {
            $policy->forceFill([
                'status' => PolicyStatus::Cancelled,
                'regulator_status' => $regulatorStatus,
            ])->save();

            $policy->payments()->where('status', PaymentStatus::Paid)->update(['requires_refund' => true]);

            return $policy;
        });
    }

    private static function plateKey(string $plate): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $plate));
    }
}
