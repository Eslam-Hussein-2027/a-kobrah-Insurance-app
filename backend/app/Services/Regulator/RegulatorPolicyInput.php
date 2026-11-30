<?php

namespace App\Services\Regulator;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaPolicyInput;
use Carbon\CarbonImmutable;
use Illuminate\Support\Traits\Localizable;
use InvalidArgumentException;

/**
 * Builds the authority's policy request (POST /inquiry and /create) from our customer and vehicle.
 * Everything printed on the policy is sent in Arabic, whatever language the customer uses.
 */
class RegulatorPolicyInput
{
    use Localizable;

    /** issuerType: 2 = employee (the API refuses 1 = owner). */
    private const ISSUER_EMPLOYEE = 2;

    /** Stand-in for fields a price preview does not depend on (nothing is saved by /inquiry). */
    private const PLACEHOLDER = '-';

    /**
     * A policy for this customer's vehicle. $forIssue = false allows a price preview before the
     * customer has given their national ID.
     */
    public function forPolicy(User $customer, Vehicle $vehicle, CarbonImmutable $start, CarbonImmutable $end, bool $forIssue = true): LisaPolicyInput
    {
        $class = $vehicle->regulator_class ?? throw new InvalidArgumentException("Vehicle {$vehicle->id} has no regulator class");
        $nationalId = $customer->national_id;

        if ($forIssue && blank($nationalId)) {
            throw new InvalidArgumentException("Customer {$customer->id} has no national ID");
        }

        return $this->withLocale('ar', fn () => new LisaPolicyInput(
            insuredsName: self::cut($vehicle->owner_name ?: $customer->name, 150),
            nidPassport: self::cut($nationalId ?: self::PLACEHOLDER, 50),
            phoneNo: (string) $customer->phone,
            nationality: $this->nationality($nationalId),
            // We do not collect e-mail addresses; the authority prints "-".
            email: null,
            address: self::nullableCut($vehicle->owner_address ?: $customer->address, 250),
            fromNoonOf: $start,
            typeOfVehicle: self::cut($class['type']['name'], 100),
            plateNo: self::cut($vehicle->plate_no, 20),
            chassisNo: self::cut($vehicle->vin, 50),
            color: self::cut($vehicle->color?->label() ?? self::PLACEHOLDER, 50),
            yearMade: $vehicle->year,
            purposeLicense: self::cut($vehicle->license_purpose?->label() ?? self::PLACEHOLDER, 100),
            regAuthority: self::nullableCut($vehicle->licensing_authority?->label(), 100),
            tonnage: $this->tonnage($class['type']['number'], $vehicle->payload_tons),
            issuanceCenter: self::nullableCut(config('insurance.policy.issuing_center'), 250),
            dayOfCarType: self::days($start, $end),
            typeVechicleId: $class['type']['id'],
            typeVechicle2Id: $class['spec']['id'],
            typeVechicle3Id: $class['detail']['id'] ?? null,
            passengersNo: $vehicle->seats !== null ? min(100, max(0, $vehicle->seats)) : null,
            engineHp: $vehicle->horsepower !== null ? min(5000, max(0, $vehicle->horsepower)) : null,
            issuerName: self::nullableCut(config('insurance.regulator.issuer_name'), 150),
            issuerType: self::ISSUER_EMPLOYEE,
        ));
    }

    /**
     * "Know the price" for a vehicle that is not registered: only the class, seats and tonnage matter
     * for the premium, the rest are stand-ins.
     *
     * @param  array{type: array{id: string, number: int, name: string}, spec: array{id: string, name: string}, detail: array{id: string, name: string}|null}  $class
     */
    public function forEstimate(User $customer, array $class, ?int $seats, ?string $payloadTons, CarbonImmutable $start, CarbonImmutable $end): LisaPolicyInput
    {
        return new LisaPolicyInput(
            insuredsName: self::cut($customer->name ?: 'عميل', 150),
            nidPassport: self::cut($customer->national_id ?: self::PLACEHOLDER, 50),
            phoneNo: (string) $customer->phone,
            nationality: null,
            email: null,
            address: null,
            fromNoonOf: $start,
            typeOfVehicle: self::cut($class['type']['name'], 100),
            plateNo: self::PLACEHOLDER,
            chassisNo: self::PLACEHOLDER,
            color: self::PLACEHOLDER,
            yearMade: (int) now(LisaClient::TIMEZONE)->year,
            purposeLicense: self::PLACEHOLDER,
            regAuthority: null,
            tonnage: $this->tonnage($class['type']['number'], $payloadTons),
            issuanceCenter: null,
            dayOfCarType: self::days($start, $end),
            typeVechicleId: $class['type']['id'],
            typeVechicle2Id: $class['spec']['id'],
            typeVechicle3Id: $class['detail']['id'] ?? null,
            passengersNo: $seats !== null ? min(100, max(0, $seats)) : null,
            engineHp: null,
        );
    }

    /** Cover length in days (dayOfCarType): a year is 365 or 366. */
    public static function days(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return (int) min(366, max(1, $start->startOfDay()->diffInDays($end->startOfDay())));
    }

    /** The authority's rule: cover starts tomorrow at the earliest (Libyan date). */
    public static function earliestStart(): CarbonImmutable
    {
        return CarbonImmutable::now(LisaClient::TIMEZONE)->addDay()->startOfDay();
    }

    /** The Libyan national number (12 digits) identifies a Libyan citizen. */
    private function nationality(?string $nationalId): ?string
    {
        return $nationalId !== null && preg_match((string) config('insurance.validation.national_id_regex'), $nationalId) === 1
            ? 'ليبي'
            : null;
    }

    /** Declared tons for goods vehicles and trailers (types 7 and 9); a head tractor declares 0. */
    private function tonnage(int $typeNumber, ?string $payloadTons): ?string
    {
        if (! RegulatorCatalog::needsTonnage($typeNumber)) {
            return null;
        }

        return $payloadTons !== null ? (string) $payloadTons : ($typeNumber === 7 ? '0' : null);
    }

    private static function cut(string $value, int $max): string
    {
        return mb_substr(trim($value), 0, $max);
    }

    private static function nullableCut(?string $value, int $max): ?string
    {
        return filled($value) ? self::cut((string) $value, $max) : null;
    }
}
