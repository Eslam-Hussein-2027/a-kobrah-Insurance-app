<?php

namespace App\Services\Pricing;

use App\Enums\PricingFactorType;
use App\Models\CoverageType;
use App\Models\Vehicle;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Immutable result of a premium calculation: net premium (tariff) + fees = premium (what is paid).
 */
final readonly class Quote
{
    /**
     * @param  list<array{type: PricingFactorType, input: int, multiplier: string, factor_id: int}>  $factors
     * @param  list<array{key: string, amount: string}>  $fees
     */
    public function __construct(
        /** Null for estimates (vehicle not registered yet). */
        public ?Vehicle $vehicle,
        public CoverageType $coverageType,
        public string $basePrice,
        public array $factors,
        public string $netPremium,
        public array $fees,
        public string $premium,
        public string $currency,
        public CarbonImmutable $calculatedAt,
        /** "tariff" (our pricing table) or "regulator" (the authority's official quote). */
        public string $source = 'tariff',
        /** Extra facts kept with the snapshot, e.g. the authority's breakdown. */
        public array $details = [],
    ) {}

    /**
     * The same quote for another cover with an amount added on top (shown as one more line with the fees):
     * the unified policy is the compulsory premium plus its addition.
     */
    public function withAddition(CoverageType $coverageType, string $key, string $amount): self
    {
        // Kept to the dirham: the authority's totals have three decimals (98.685 + 100 = 198.685).
        $amount = Money::format($amount);

        return new self(
            vehicle: $this->vehicle,
            coverageType: $coverageType,
            basePrice: $this->basePrice,
            factors: $this->factors,
            netPremium: $this->netPremium,
            fees: [...$this->fees, ['key' => $key, 'amount' => $amount]],
            premium: Money::format((float) $this->premium + (float) $amount),
            currency: $this->currency,
            calculatedAt: $this->calculatedAt,
            source: $this->source,
            details: $this->details + [$key => ['base_premium' => $this->premium, 'addition' => $amount]],
        );
    }

    public function isOfficial(): bool
    {
        return $this->source === 'regulator';
    }

    /**
     * Persisted on the policy for audit (pricing factors are admin-editable).
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'coverage_type_code' => $this->coverageType->code,
            'base_price' => $this->basePrice,
            'factors' => array_map(fn (array $factor) => [
                'type' => $factor['type']->value,
                'input' => $factor['input'],
                'multiplier' => $factor['multiplier'],
                'factor_id' => $factor['factor_id'],
            ], $this->factors),
            'net_premium' => $this->netPremium,
            'fees' => $this->fees,
            'premium' => $this->premium,
            'currency' => $this->currency,
            'calculated_at' => $this->calculatedAt->toIso8601String(),
            'source' => $this->source,
        ] + $this->details;
    }
}
