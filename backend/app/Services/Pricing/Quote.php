<?php

namespace App\Services\Pricing;

use App\Enums\PricingFactorType;
use App\Models\CoverageType;
use App\Models\Vehicle;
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
