<?php

namespace App\Services\Regulator\Lisa;

/** A main vehicle type (GET /get-type-vehicles), e.g. "سيارات خاصة". */
final readonly class LisaVehicleType
{
    public function __construct(
        /** Sent as typeVechicleId. */
        public string $id,
        /** Catalog number. Types 7 (goods / head tractor) and 9 (trailer) need the tonnage. */
        public int $number,
        public string $name,
        public bool $deactivated,
    ) {}

    /** @param  array<string, mixed>  $row */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) ($row['id'] ?? ''),
            number: (int) ($row['number'] ?? 0),
            name: trim((string) ($row['typeVehicle'] ?? '')),
            deactivated: (bool) ($row['isDeactivate'] ?? false),
        );
    }
}
