<?php

namespace App\Services\Travel;

use App\Enums\TravelZone;
use App\Services\Pricing\TravelQuote;
use App\Services\Travel\EuroAssist\EuroAssistDraft;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * The price of one travel policy for chosen travellers: from our table (price per traveller × travellers)
 * or, with the Euro Assist link on, the premium Euro Assist calculated for its draft policy.
 */
final readonly class TravelPrice
{
    public const SOURCE_TARIFF = 'tariff';

    public const SOURCE_EUROASSIST = 'euroassist';

    public function __construct(
        public TravelZone $zone,
        public int $days,
        public int $travellers,
        public string $premium,
        public string $currency,
        public string $source,
        public int $rateId,
        /** Our table's price per traveller (shown only when it is the price). */
        public string $pricePerTraveller,
        public CarbonImmutable $calculatedAt,
        public ?EuroAssistDraft $draft = null,
    ) {}

    public static function fromTariff(TravelQuote $quote): self
    {
        return new self(
            zone: $quote->zone(),
            days: $quote->days(),
            travellers: $quote->travellers,
            premium: $quote->premium,
            currency: $quote->currency,
            source: self::SOURCE_TARIFF,
            rateId: $quote->rate->id,
            pricePerTraveller: (string) $quote->rate->price,
            calculatedAt: $quote->calculatedAt,
        );
    }

    public static function fromDraft(TravelQuote $quote, EuroAssistDraft $draft): self
    {
        return new self(
            zone: $quote->zone(),
            days: $quote->days(),
            travellers: $quote->travellers,
            premium: $draft->premium,
            currency: $quote->currency,
            source: self::SOURCE_EUROASSIST,
            rateId: $quote->rate->id,
            pricePerTraveller: (string) $quote->rate->price,
            calculatedAt: CarbonImmutable::now(),
            draft: $draft,
        );
    }

    public function fromEuroAssist(): bool
    {
        return $this->source === self::SOURCE_EUROASSIST;
    }

    /**
     * Kept on the policy for audit (our table and Euro Assist's prices can change).
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return array_filter([
            'product' => 'travel',
            'source' => $this->source,
            'zone' => $this->zone->value,
            'days' => $this->days,
            'rate_id' => $this->rateId,
            // Our table's price; with Euro Assist on, for reference only.
            'price_per_traveller' => $this->pricePerTraveller,
            'travellers' => $this->travellers,
            'premium' => $this->premium,
            'currency' => $this->currency,
            'euroassist_policy_id' => $this->draft?->id,
            'euroassist_zone' => $this->fromEuroAssist() ? (int) (config('insurance.euroassist.zones')[$this->zone->value] ?? 0) : null,
            'euroassist_plan' => $this->fromEuroAssist() ? (int) config('insurance.euroassist.plan') : null,
            'euroassist_currency' => $this->draft?->currency,
            'calculated_at' => $this->calculatedAt->toIso8601String(),
        ], fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'zone' => $this->zone->toArray(),
            'days' => $this->days,
            'travellers' => $this->travellers,
            // Only our table prices per traveller; Euro Assist's premium depends on each traveller's age.
            'price_per_traveller' => $this->fromEuroAssist() ? null : $this->pricePerTraveller,
            'premium' => Money::format($this->premium),
            'currency' => $this->currency,
            'source' => $this->source,
        ];
    }
}
