<?php

namespace App\Services\Travel\EuroAssist;

use App\Models\InsuredPerson;
use App\Models\PolicyTraveller;
use Carbon\CarbonImmutable;

/**
 * One traveller as Euro Assist needs them: Latin names as in the passport, birth date, passport,
 * gender and nationality.
 */
final readonly class EuroAssistTraveller
{
    /** Passport names: Latin letters, spaces, hyphens, apostrophes and dots. */
    private const LATIN_NAME = "/^[A-Za-z][A-Za-z .'\\-]*$/";

    public function __construct(
        public string $firstName,
        public string $lastName,
        public CarbonImmutable $birthDate,
        public string $passportNo,
        /** "male" / "female" */
        public ?string $gender,
        /** ISO 3166-1 alpha-2 */
        public ?string $nationality,
        /** Our PersonRelationship value (to the account holder): decides family or group, and the members' relationship. */
        public ?string $relationship = null,
    ) {}

    public static function fromPerson(InsuredPerson $person): self
    {
        return new self(
            firstName: trim($person->full_name),
            lastName: trim((string) $person->surname),
            birthDate: CarbonImmutable::parse($person->birth_date->toDateString()),
            passportNo: trim((string) $person->passport_no),
            gender: $person->gender?->value,
            nationality: $person->nationality,
            relationship: $person->relationship?->value,
        );
    }

    /** From the copy kept on the policy when it was created. */
    public static function fromSnapshot(PolicyTraveller $traveller): self
    {
        $first = $traveller->first_name;
        $last = $traveller->last_name;

        // Policies created before the names were kept apart: the last word is the surname.
        if ($first === null) {
            $words = preg_split('/\s+/', trim($traveller->full_name)) ?: [];
            $last = count($words) > 1 ? (string) array_pop($words) : '';
            $first = implode(' ', $words);
        }

        return new self(
            firstName: trim($first),
            lastName: trim((string) $last),
            birthDate: CarbonImmutable::parse($traveller->birth_date->toDateString()),
            passportNo: trim($traveller->passport_no),
            gender: $traveller->gender,
            nationality: $traveller->nationality,
            relationship: $traveller->insuredPerson?->relationship?->value,
        );
    }

    public static function isLatinName(?string $name): bool
    {
        return $name !== null && preg_match(self::LATIN_NAME, trim($name)) === 1;
    }

    public function name(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    /** Both names in Latin letters, as Euro Assist prints them on the certificate (visa applications). */
    public function hasLatinName(): bool
    {
        return self::isLatinName($this->firstName) && self::isLatinName($this->lastName);
    }

    /** Gender and nationality are required there (older saved persons may not have them). */
    public function isComplete(): bool
    {
        return $this->gender !== null && $this->nationality !== null && $this->passportNo !== '';
    }
}
