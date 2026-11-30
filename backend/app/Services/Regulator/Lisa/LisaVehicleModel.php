<?php

namespace App\Services\Regulator\Lisa;

/**
 * A specific (GET /get-spec-vehicles) or detail (GET /get-detail-vehicles) vehicle model with its
 * tariff under Decision 126/2022.
 */
final readonly class LisaVehicleModel
{
    public function __construct(
        /** Sent as typeVechicle2Id (specific) or typeVechicle3Id (detail). */
        public string $id,
        public string $typeId,
        public int $number,
        public string $name,
        /** Annual net premium in LYD, 3 decimals. */
        public string $premiumYear,
    ) {}

    /** @param  array<string, mixed>  $row */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) ($row['id'] ?? ''),
            typeId: (string) ($row['typeVehicleId'] ?? ''),
            number: (int) ($row['number'] ?? 0),
            name: trim((string) ($row['specVehicle'] ?? $row['detailVehicle'] ?? $row['name'] ?? '')),
            premiumYear: LisaAmount::format($row['premiumYear'] ?? 0),
        );
    }
}
