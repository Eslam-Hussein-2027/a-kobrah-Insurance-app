<?php

namespace App\Services\Travel\EuroAssist;

use App\Enums\TravelZone;
use App\Support\Country;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The body of POST /Policy/Create Policy: the first traveller, the others as members, the period,
 * Euro Assist's zone and plan. The destination is left empty: the certificate then shows the zone.
 */
final readonly class EuroAssistPolicyInput
{
    private const SINGLE = 1;

    private const GROUP = 2;

    /** Our relationships → Euro Assist's (1 spouse, 2 child, 3 parent). */
    private const RELATIONSHIPS = ['spouse' => 1, 'child' => 2, 'parent' => 3];

    /**
     * @param  list<EuroAssistTraveller>  $travellers  first = the main traveller
     */
    public function __construct(
        public array $travellers,
        public CarbonImmutable $from,
        public int $days,
        public int $zone,
        public int $plan,
    ) {
        if ($travellers === []) {
            throw new InvalidArgumentException('A policy needs at least one traveller.');
        }
    }

    /**
     * @param  list<EuroAssistTraveller>  $travellers
     */
    public static function make(TravelZone $zone, int $days, CarbonImmutable $from, array $travellers): self
    {
        return new self($travellers, $from->startOfDay(), $days, self::zoneId($zone), (int) config('insurance.euroassist.plan'));
    }

    /** Euro Assist's zone for one of ours (config insurance.euroassist.zones). */
    public static function zoneId(TravelZone $zone): int
    {
        $id = (int) (config('insurance.euroassist.zones')[$zone->value] ?? 0);

        return $id > 0 ? $id : throw new InvalidArgumentException("No Euro Assist zone set for \"{$zone->value}\" (EUROASSIST_ZONE_".strtoupper($zone->value).').');
    }

    public function to(): CarbonImmutable
    {
        return $this->from->addDays($this->days - 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $main = $this->travellers[0];

        $body = [
            'policyType' => count($this->travellers) === 1 ? self::SINGLE : self::GROUP,
            ...$this->person($main),
            'fromDate' => self::date($this->from),
            'toDate' => self::date($this->to()),
            'duration' => $this->days,
            // Spelled as in their API.
            'polcyZone' => (string) $this->zone,
            'policyPlan' => (string) $this->plan,
            'destination' => null,
        ];

        if (count($this->travellers) > 1) {
            $body['members'] = array_map(fn (EuroAssistTraveller $member) => [
                ...$this->person($member),
                'relationship' => self::RELATIONSHIPS[$member->relationship ?? ''] ?? null,
            ], array_slice($this->travellers, 1));
        }

        return $body;
    }

    /** Same travellers, dates, zone and plan → same fingerprint: a price already asked for can be reused. */
    public function fingerprint(): string
    {
        return hash('sha256', (string) json_encode($this->toArray()));
    }

    /**
     * @return array<string, mixed>
     */
    private function person(EuroAssistTraveller $traveller): array
    {
        $nationality = Country::numeric($traveller->nationality)
            ?? throw new InvalidArgumentException('Unknown nationality for '.$traveller->name());

        return [
            'firstName' => mb_strtoupper($traveller->firstName),
            'lastName' => mb_strtoupper($traveller->lastName),
            'dateOfBirth' => self::date($traveller->birthDate),
            'passportNo' => mb_strtoupper($traveller->passportNo),
            'nationality' => $nationality,
            'gender' => match ($traveller->gender) {
                'male' => 1,
                'female' => 2,
                default => throw new InvalidArgumentException('Unknown gender for '.$traveller->name()),
            },
        ];
    }

    /** Midnight of that calendar day, written as their examples ("2026-12-01T00:00:00.000Z"). */
    private static function date(CarbonImmutable $date): string
    {
        return $date->format('Y-m-d').'T00:00:00.000Z';
    }
}
