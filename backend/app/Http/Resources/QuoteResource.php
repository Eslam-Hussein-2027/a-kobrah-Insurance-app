<?php

namespace App\Http\Resources;

use App\Services\Pricing\Quote;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Quote $resource */
class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $quote = $this->resource;

        return [
            'vehicle' => $quote->vehicle ? new VehicleResource($quote->vehicle) : null,
            'coverage_type' => new CoverageTypeResource($quote->coverageType),
            'base_price' => $quote->basePrice,
            'factors' => array_map(fn (array $factor) => [
                'type' => $factor['type']->value,
                'label' => $factor['type']->label(),
                'input' => $factor['input'],
                'multiplier' => $factor['multiplier'],
            ], $quote->factors),
            'net_premium' => Money::format($quote->netPremium),
            'fees' => array_map(fn (array $fee) => [
                'key' => $fee['key'],
                'label' => __('fees.'.$fee['key']),
                'amount' => Money::format($fee['amount']),
            ], $quote->fees),
            'premium' => Money::format($quote->premium),
            'currency' => $quote->currency,
            'calculated_at' => $quote->calculatedAt->toIso8601String(),
            // true when the Insurance Supervisory Authority priced it (official tariff).
            'official' => $quote->isOfficial(),
        ];
    }
}
