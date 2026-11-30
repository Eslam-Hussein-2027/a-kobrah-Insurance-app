<?php

namespace App\Http\Resources;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vehicle */
class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_name' => $this->owner_name,
            'owner_address' => $this->owner_address,
            'plate_no' => $this->plate_no,
            'vin' => $this->vin,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'engine_cc' => $this->engine_cc,
            'horsepower' => $this->horsepower,
            'color' => $this->color?->toArray(),
            'country_of_origin' => $this->country_of_origin?->toArray(),
            'license_purpose' => $this->license_purpose?->toArray(),
            'seats' => $this->seats,
            'payload_tons' => $this->payload_tons,
            'licensing_authority' => $this->licensing_authority?->toArray(),
            // The authority's class, when it is linked: {type, spec, detail} as {value, label}.
            'regulator_class' => $this->regulatorClassData(),
            'details_complete' => $this->hasRegistrationDetails(),
            'age_years' => $this->ageInYears(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, array{value: string, label: string}|int|null>|null
     */
    private function regulatorClassData(): ?array
    {
        $class = $this->regulator_class;

        if (! is_array($class) || ! isset($class['type']['id'], $class['spec']['id'])) {
            return null;
        }

        $choice = fn (?array $item) => $item ? ['value' => (string) $item['id'], 'label' => (string) $item['name']] : null;

        return [
            'type' => $choice($class['type']),
            'type_number' => (int) ($class['type']['number'] ?? 0),
            'spec' => $choice($class['spec']),
            'detail' => $choice($class['detail'] ?? null),
        ];
    }
}
