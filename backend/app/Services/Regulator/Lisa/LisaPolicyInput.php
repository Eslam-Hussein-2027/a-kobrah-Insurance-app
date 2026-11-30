<?php

namespace App\Services\Regulator\Lisa;

use Carbon\CarbonImmutable;

/**
 * Body of POST /create and POST /inquiry (identical). camelCase on the wire; nulls are left out.
 */
final readonly class LisaPolicyInput
{
    public function __construct(
        // Insured
        public string $insuredsName,
        public string $nidPassport,
        /** Local Libyan mobile, 09[1-5] + 7 digits. */
        public string $phoneNo,
        public ?string $nationality,
        public ?string $email,
        public ?string $address,
        /** Libyan date; must be tomorrow or later. Cover runs from noon of this day. */
        public CarbonImmutable $fromNoonOf,
        // Vehicle (printed on the policy)
        public string $typeOfVehicle,
        public string $plateNo,
        public string $chassisNo,
        public string $color,
        public int $yearMade,
        public string $purposeLicense,
        public ?string $regAuthority,
        /** Metric tons; needed for vehicle type numbers 7 and 9. */
        public ?string $tonnage,
        public ?string $issuanceCenter,
        // Calculation
        public int $dayOfCarType,
        public string $typeVechicleId,
        public string $typeVechicle2Id,
        public ?string $typeVechicle3Id,
        public ?int $passengersNo,
        public ?int $engineHp,
        // Issuer shown on the PDF and in the authority's reports
        public ?string $issuerName = null,
        public ?int $issuerType = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'insuredsName' => $this->insuredsName,
            'nationality' => $this->nationality,
            'nidPassport' => $this->nidPassport,
            'phoneNo' => $this->phoneNo,
            'email' => $this->email,
            'address' => $this->address,
            // ISO 8601 in Libyan local time (UTC+02:00), as in the API guide's examples.
            // The calendar date of the start, at 00:00 Libyan time (the authority's own examples).
            'fromNoonOf' => CarbonImmutable::parse($this->fromNoonOf->toDateString(), LisaClient::TIMEZONE)->format('Y-m-d\TH:i:sP'),
            'typeOfVehicle' => $this->typeOfVehicle,
            'plateNo' => $this->plateNo,
            'chassisNo' => $this->chassisNo,
            'color' => $this->color,
            'yearMade' => $this->yearMade,
            'tonnage' => $this->tonnage !== null ? (float) $this->tonnage : null,
            'regAuthority' => $this->regAuthority,
            'purposeLicense' => $this->purposeLicense,
            'issuanceCenter' => $this->issuanceCenter,
            'dayOfCarType' => $this->dayOfCarType,
            'typeVechicleId' => $this->typeVechicleId,
            'typeVechicle2Id' => $this->typeVechicle2Id,
            'typeVechicle3Id' => $this->typeVechicle3Id,
            'passengersNo' => $this->passengersNo,
            'engineHp' => $this->engineHp,
            'issuerName' => $this->issuerName,
            'issuerType' => $this->issuerType,
        ], fn ($value) => $value !== null && $value !== '');
    }
}
