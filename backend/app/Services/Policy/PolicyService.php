<?php

namespace App\Services\Policy;

use App\Enums\EuroAssistStatus;
use App\Enums\InsuranceProduct;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Enums\RegulatorStatus;
use App\Enums\TravelZone;
use App\Exceptions\BusinessRuleException;
use App\Jobs\GeneratePolicyPdf;
use App\Models\CoverageType;
use App\Models\InsuredPerson;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DocumentNumberGenerator;
use App\Services\Pricing\QuoteService;
use App\Services\Regulator\RegulatorIssuer;
use App\Services\Regulator\RegulatorPolicyInput;
use App\Services\Regulator\RegulatorPool;
use App\Services\Travel\EuroAssistIssuer;
use App\Services\Travel\TravelPricing;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PolicyService
{
    public function __construct(
        private readonly QuoteService $quotes,
        private readonly TravelPricing $travelPricing,
        private readonly DocumentNumberGenerator $numbers,
        private readonly RegulatorPool $pool,
    ) {}

    /**
     * Earliest start of a compulsory motor policy: tomorrow (Libyan date), as the unified policy's
     * general conditions require (the authority refuses same-day or past starts).
     */
    public static function earliestMotorStart(): CarbonImmutable
    {
        return CarbonImmutable::parse(RegulatorPolicyInput::earliestStart()->toDateString());
    }

    /**
     * Create a policy awaiting payment. The premium is always recalculated server-side.
     */
    public function createPending(
        User $customer,
        Vehicle $vehicle,
        CoverageType $coverageType,
        ?CarbonImmutable $startDate = null,
    ): Policy {
        if (! $customer->hasCompleteProfile()) {
            throw new BusinessRuleException(__('messages.policy.kyc_required'));
        }

        // The policy document prints the owner and registration details.
        if (! $vehicle->hasRegistrationDetails()) {
            throw new BusinessRuleException(__('messages.vehicle.details_missing'));
        }

        $start = ($startDate ?? self::earliestMotorStart())->startOfDay();
        $end = $this->motorEndDate($start);

        if ($this->hasOverlappingPolicy($vehicle, $start, $end)) {
            throw new BusinessRuleException(__('messages.policy.overlap'));
        }

        // Issued at the authority after payment (not the unified policy: it has the company's number only).
        if ($this->quotes->pricedByRegulator($coverageType)) {
            $this->pool->assertCanIssue();
        }

        // With the authority linked this is its official quote for this exact customer, vehicle and period.
        $quote = $this->quotes->calculate($vehicle, $coverageType, $start, $end, forIssue: true);

        return DB::transaction(fn () => Policy::create([
            'policy_no' => $this->numbers->next((string) config('insurance.policy.number_prefix')),
            'user_id' => $customer->id,
            'product' => $coverageType->product(),
            'vehicle_id' => $vehicle->id,
            'coverage_type_id' => $coverageType->id,
            'start_date' => $start,
            'end_date' => $end,
            'premium' => $quote->premium,
            'pricing_snapshot' => $quote->snapshot(),
            'status' => PolicyStatus::PendingPayment,
        ]));
    }

    /**
     * Travel policy awaiting payment, for one or more of the customer's saved persons. With the Euro
     * Assist link on, the price is Euro Assist's and its draft policy is kept for publishing after payment.
     *
     * @param  Collection<int, InsuredPerson>  $travellers
     */
    public function createPendingTravel(
        User $customer,
        TravelZone $zone,
        int $days,
        CarbonImmutable $startDate,
        Collection $travellers,
    ): Policy {
        $start = $startDate->startOfDay();
        $price = $this->travelPricing->price($customer, $zone, $days, $start, $travellers, forIssue: true);

        return DB::transaction(function () use ($customer, $zone, $days, $start, $travellers, $price) {
            $policy = Policy::create([
                'policy_no' => $this->numbers->next((string) config('insurance.policy.number_prefix')),
                'user_id' => $customer->id,
                'product' => InsuranceProduct::Travel,
                'travel_zone' => $zone,
                'travel_days' => $days,
                'start_date' => $start,
                'end_date' => $start->addDays($days - 1),
                'premium' => $price->premium,
                'pricing_snapshot' => $price->snapshot(),
                'status' => PolicyStatus::PendingPayment,
                'euroassist_policy_id' => $price->draft?->id,
                'euroassist_policy_no' => $price->draft?->policyNo,
                'euroassist_status' => $price->draft !== null ? EuroAssistStatus::Draft : null,
            ]);

            $policy->travellers()->createMany($travellers->map(fn (InsuredPerson $person) => [
                'insured_person_id' => $person->id,
                'full_name' => $person->displayName(),
                'first_name' => $person->full_name,
                'last_name' => $person->surname,
                'gender' => $person->gender?->value,
                'nationality' => $person->nationality,
                'birth_date' => $person->birth_date,
                'passport_no' => $person->passport_no,
            ])->all());

            return $policy;
        });
    }

    public function cancelPending(Policy $policy): Policy
    {
        if (! $policy->isPendingPayment()) {
            throw new BusinessRuleException(__('messages.policy.not_pending'));
        }

        $policy->update(['status' => PolicyStatus::Cancelled]);

        return $policy;
    }

    /**
     * "Pay at office": an admin records the cash/POS payment and the policy is activated.
     * Online payments activate through PaymentService::sync() → activate().
     */
    public function confirmOfficePayment(Policy $policy, User $admin, ?string $receiptReference = null): Policy
    {
        return DB::transaction(function () use ($policy, $admin, $receiptReference) {
            /** @var Policy $locked */
            $locked = Policy::query()->whereKey($policy->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPendingPayment()) {
                throw new BusinessRuleException(__('messages.policy.not_pending'));
            }

            $locked->payments()
                ->where('method', PaymentMethod::Online)
                ->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Failed, 'failure_reason' => 'paid_at_office']);

            $locked->payments()->create([
                'amount' => $locked->premium,
                'method' => PaymentMethod::Office,
                'gateway_ref' => $receiptReference,
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'confirmed_by' => $admin->id,
            ]);

            return $this->activate($locked);
        });
    }

    /**
     * Move a paid policy to ACTIVE and queue its PDF (or, in live mode, to ISSUING at the authority).
     * If payment arrived after the requested start date, coverage starts today (full term preserved),
     * and in any case not before the activation delay has passed (Policy::issuanceTimes()).
     */
    public function activate(Policy $policy): Policy
    {
        // Live link: the policy becomes valid only once the authority issues it (official number and PDF).
        if (RegulatorIssuer::shouldIssue($policy)) {
            $policy->update([
                'status' => PolicyStatus::Issuing,
                'regulator_status' => RegulatorStatus::Pending,
                'regulator_error' => null,
            ]);

            $policyId = $policy->id;
            DB::afterCommit(fn () => app(RegulatorIssuer::class)->issueAfterPayment($policyId));

            return $policy;
        }

        // Euro Assist link: the travel policy becomes valid once Euro Assist publishes it (its number and certificate).
        if (EuroAssistIssuer::shouldPublish($policy)) {
            $policy->update([
                'status' => PolicyStatus::Issuing,
                'euroassist_status' => EuroAssistStatus::Pending,
                'euroassist_error' => null,
            ]);

            $policyId = $policy->id;
            DB::afterCommit(fn () => app(EuroAssistIssuer::class)->publishAfterPayment($policyId));

            return $policy;
        }

        $today = CarbonImmutable::today();

        if ($policy->start_date->lt($today)) {
            $policy->forceFill(['start_date' => $today, 'end_date' => $this->endDateFor($policy, $today)]);
        }

        // Cover begins two hours after issuance at the earliest (company rule).
        $policy->forceFill(['status' => PolicyStatus::Active, ...$policy->issuanceTimes()])->save();

        GeneratePolicyPdf::dispatch($policy->id)->afterCommit();

        return $policy;
    }

    /** Same term length as purchased: one year (motor) or the trip length (travel). */
    private function endDateFor(Policy $policy, CarbonImmutable $start): CarbonImmutable
    {
        return $policy->isTravel()
            ? $start->addDays((int) $policy->travel_days - 1)
            : $this->motorEndDate($start);
    }

    /**
     * Compulsory motor cover runs from noon of the start date to noon of the same date a year later
     * (as printed on the regulator's policy: من ظهر يوم … إلى ظهر يوم …).
     */
    private function motorEndDate(CarbonImmutable $start): CarbonImmutable
    {
        return $start->addMonthsNoOverflow((int) config('insurance.policy.duration_months'));
    }

    /** Noon-to-noon periods: a renewal may start on the day the previous policy ends. */
    private function hasOverlappingPolicy(Vehicle $vehicle, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return $vehicle->policies()
            ->whereIn('status', PolicyStatus::blocking())
            ->whereDate('start_date', '<', $end)
            ->whereDate('end_date', '>', $start)
            ->exists();
    }
}
