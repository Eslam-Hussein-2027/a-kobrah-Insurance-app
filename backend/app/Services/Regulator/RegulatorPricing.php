<?php

namespace App\Services\Regulator;

use App\Exceptions\BusinessRuleException;
use App\Models\CoverageType;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Pricing\Quote;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\Lisa\LisaQuote;
use Carbon\CarbonImmutable;

/**
 * Compulsory motor premiums from the authority (POST /inquiry, Decision 126/2022): the same amount its
 * POST /create charges for the same inputs, so what the customer pays always matches the policy.
 */
class RegulatorPricing
{
    public function __construct(
        private readonly LisaClient $client,
        private readonly RegulatorPolicyInput $inputs,
        private readonly RegulatorCatalog $catalog,
    ) {}

    /**
     * $forIssue: the customer is about to buy, so their real identity is sent (complete profile required).
     */
    public function quote(Vehicle $vehicle, CoverageType $coverageType, CarbonImmutable $start, CarbonImmutable $end, bool $forIssue = false): Quote
    {
        if (! $vehicle->hasRegulatorClass()) {
            throw new BusinessRuleException(__('messages.vehicle.details_missing'));
        }

        $vehicle->loadMissing('user');

        return $this->ask(
            fn () => $this->client->inquiry($this->inputs->forPolicy($vehicle->user, $vehicle, $start, $end, $forIssue)),
            $vehicle,
            $coverageType,
        );
    }

    /** "Know the price" for a vehicle that is not registered: the class, seats and tonnage set the premium. */
    public function estimate(User $customer, CoverageType $coverageType, string $typeId, string $specId, ?string $detailId, ?int $seats, ?string $payloadTons): Quote
    {
        try {
            $class = $this->catalog->classify($typeId, $specId, $detailId);
        } catch (LisaException $exception) {
            throw RegulatorErrors::forCustomer($exception);
        }

        $start = RegulatorPolicyInput::earliestStart();

        return $this->ask(
            fn () => $this->client->inquiry($this->inputs->forEstimate(
                $customer,
                $class,
                $seats,
                $payloadTons,
                $start,
                $start->addMonthsNoOverflow((int) config('insurance.policy.duration_months')),
            )),
            null,
            $coverageType,
        );
    }

    /**
     * @param  callable(): LisaQuote  $inquiry
     */
    private function ask(callable $inquiry, ?Vehicle $vehicle, CoverageType $coverageType): Quote
    {
        try {
            $official = $inquiry();
        } catch (LisaException $exception) {
            throw RegulatorErrors::forCustomer($exception);
        }

        return new Quote(
            vehicle: $vehicle,
            coverageType: $coverageType,
            basePrice: $official->netPremium,
            factors: [],
            netPremium: $official->netPremium,
            // Same keys as our own fees (lang/*/fees.php), so the app, admin and PDF show them alike.
            fees: [
                ['key' => 'tax', 'amount' => $official->tax],
                ['key' => 'supervision', 'amount' => $official->supervisionFees],
                ['key' => 'stamp', 'amount' => $official->stamp],
                ['key' => 'issuance', 'amount' => $official->issuingFees],
            ],
            premium: $official->totalPremium,
            currency: (string) config('insurance.currency'),
            calculatedAt: CarbonImmutable::now(),
            source: 'regulator',
            details: [
                'regulator' => [
                    'total_premium' => $official->totalPremium,
                    'from_noon_of' => $official->fromNoonOf?->toDateString(),
                    'to_noon_of' => $official->toNoonOf?->toDateString(),
                    'warnings' => $official->warnings,
                    'vehicle_class' => $vehicle?->regulator_class,
                ],
            ],
        );
    }
}
