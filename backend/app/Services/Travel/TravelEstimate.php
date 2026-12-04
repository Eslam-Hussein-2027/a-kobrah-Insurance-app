<?php

namespace App\Services\Travel;

use App\Enums\TravelZone;
use App\Support\Money;

/**
 * The price calculator's answer: each traveller's price by age and the total, from our table or from
 * Euro Assist's price list. Nothing is kept: the price is fixed when the travellers are chosen.
 */
final readonly class TravelEstimate
{
    /**
     * @param  list<array{age: int, premium: string}>  $travellers
     */
    public function __construct(
        public TravelZone $zone,
        public int $days,
        public array $travellers,
        public string $currency,
        public string $source,
    ) {}

    public function premium(): string
    {
        return (string) array_sum(array_map(fn (array $traveller) => (float) $traveller['premium'], $this->travellers));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'zone' => $this->zone->toArray(),
            'days' => $this->days,
            'travellers' => array_map(fn (array $traveller) => [
                'age' => $traveller['age'],
                'premium' => Money::format($traveller['premium']),
            ], $this->travellers),
            'premium' => Money::format($this->premium()),
            'currency' => $this->currency,
            'source' => $this->source,
        ];
    }
}
