<?php

namespace App\Services\Travel\EuroAssist;

use App\Enums\TravelZone;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The body of POST /Policy/Create Policy: the first traveller, the others as members, the period,
 * Euro Assist's zone and plan. The destination is left empty: the certificate then shows the zone.
 *
 * Nationalities and relationships are sent as Euro Assist's own ids, read from their lists
 * (EuroAssistLookups). A family (the account holder with their spouse and children) goes as a family
 * policy; any other set of travellers as a group.
 */
final readonly class EuroAssistPolicyInput
{
    public const SINGLE = 1;

    public const GROUP = 2;

    public const FAMILY = 3;

    /** Our relationships (to the account holder) that Euro Assist's family policy covers. */
    private const FAMILY_MEMBERS = ['spouse', 'child'];

    /**
     * @param  list<EuroAssistTraveller>  $travellers  first = the main traveller
     * @param  list<int>  $nationalities  Euro Assist's country id of each traveller
     * @param  list<int|null>  $relationships  Euro Assist's relationship id of each traveller (the first is null)
     */
    public function __construct(
        public array $travellers,
        public CarbonImmutable $from,
        public int $days,
        public int $zone,
        public int $plan,
        public int $policyType,
        public array $nationalities,
        public array $relationships,
    ) {
        if ($travellers === []) {
            throw new InvalidArgumentException('A policy needs at least one traveller.');
        }
    }

    /**
     * @param  list<EuroAssistTraveller>  $travellers
     *
     * @throws EuroAssistNationalityNotListed a traveller's nationality is not in Euro Assist's list
     * @throws InvalidArgumentException
     */
    public static function make(TravelZone $zone, int $days, CarbonImmutable $from, array $travellers, EuroAssistLookups $lookups): self
    {
        $nationalities = [];
        $notListed = [];

        foreach ($travellers as $traveller) {
            $id = $lookups->countryId($traveller->nationality);
            $id === null ? $notListed[] = $traveller : $nationalities[] = $id;
        }

        if ($notListed !== []) {
            throw new EuroAssistNationalityNotListed($notListed);
        }

        $relationships = array_map(
            fn (EuroAssistTraveller $traveller, int $index) => $index === 0 ? null : $lookups->relationshipId($traveller->relationship, $traveller->gender),
            $travellers,
            array_keys($travellers),
        );

        return new self(
            $travellers,
            $from->startOfDay(),
            $days,
            self::zoneId($zone),
            (int) config('insurance.euroassist.plan'),
            self::policyType($travellers, $relationships),
            $nationalities,
            $relationships,
        );
    }

    /** Euro Assist's zone for one of ours (config insurance.euroassist.zones). */
    public static function zoneId(TravelZone $zone): int
    {
        $id = (int) (config('insurance.euroassist.zones')[$zone->value] ?? 0);

        return $id > 0 ? $id : throw new InvalidArgumentException("No Euro Assist zone set for \"{$zone->value}\" (EUROASSIST_ZONE_".strtoupper($zone->value).').');
    }

    /**
     * One traveller: single. The account holder travelling with their spouse and children, each known to
     * Euro Assist: family. Anyone else (parents, friends, a trip without the holder): group.
     *
     * @param  list<EuroAssistTraveller>  $travellers
     * @param  list<int|null>  $relationships
     */
    private static function policyType(array $travellers, array $relationships): int
    {
        if (count($travellers) === 1) {
            return self::SINGLE;
        }

        if ($travellers[0]->relationship !== 'self') {
            return self::GROUP;
        }

        foreach (array_slice($travellers, 1, preserve_keys: true) as $index => $member) {
            if (! in_array($member->relationship, self::FAMILY_MEMBERS, true) || $relationships[$index] === null) {
                return self::GROUP;
            }
        }

        return self::FAMILY;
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
            'policyType' => $this->policyType,
            ...$this->person($main, $this->nationalities[0]),
            'fromDate' => self::date($this->from),
            'toDate' => self::date($this->to()),
            'duration' => $this->days,
            // Spelled as in their API.
            'polcyZone' => (string) $this->zone,
            'policyPlan' => (string) $this->plan,
            'destination' => null,
        ];

        if (count($this->travellers) > 1) {
            $body['members'] = array_map(fn (int $index) => [
                ...$this->person($this->travellers[$index], $this->nationalities[$index]),
                'relationship' => $this->relationships[$index] ?? null,
            ], range(1, count($this->travellers) - 1));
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
    private function person(EuroAssistTraveller $traveller, int $nationality): array
    {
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
