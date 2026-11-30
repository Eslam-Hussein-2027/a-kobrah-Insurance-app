<?php

namespace App\Http\Requests\Vehicle;

use App\Enums\LicensePurpose;
use App\Enums\LicensingAuthority;
use App\Enums\ManufactureCountry;
use App\Enums\VehicleColor;
use App\Http\Requests\ApiRequest;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\RegulatorCatalog;
use App\Services\Regulator\RegulatorErrors;
use App\Services\Regulator\RegulatorMode;
use App\Support\Digits;
use App\Support\PlateNumber;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreVehicleRequest extends ApiRequest
{
    protected function numericInputs(): array
    {
        return ['year', 'engine_cc', 'horsepower', 'seats', 'payload_tons'];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $normalized = [];

        if (is_string($this->input('plate_no'))) {
            $normalized['plate_no'] = PlateNumber::format($this->input('plate_no'));
        }

        if (is_string($this->input('vin'))) {
            $normalized['vin'] = strtoupper((string) Digits::toWestern(str_replace(' ', '', $this->input('vin'))));
        }

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_address' => ['required', 'string', 'max:255'],
            'plate_no' => ['required', 'string', 'max:20'],
            'vin' => [
                'required',
                'string',
                'regex:'.config('insurance.validation.vin_regex'),
                Rule::unique('vehicles', 'vin')->ignore($this->route('vehicle')),
            ],
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'year' => [
                'required',
                'integer',
                'between:'.config('insurance.validation.min_vehicle_year').','.(now()->year + 1),
            ],
            'engine_cc' => ['required', 'integer', 'between:50,10000'],
            // As written on the registration (القوة بالحصان).
            'horsepower' => ['required', 'integer', 'between:1,2000'],
            'color' => ['required', Rule::enum(VehicleColor::class)],
            'country_of_origin' => ['required', Rule::enum(ManufactureCountry::class)],
            'license_purpose' => ['required', Rule::enum(LicensePurpose::class)],
            'seats' => ['required', 'integer', 'between:'.config('vehicles.seats.min').','.config('vehicles.seats.max')],
            'licensing_authority' => ['required', Rule::enum(LicensingAuthority::class)],
            // Goods vehicles only, in tonnes.
            'payload_tons' => ['nullable', 'numeric', 'between:0,200'],
        ] + $this->regulatorRules();
    }

    /**
     * With the authority linked, the vehicle's official class (from GET /vehicles/regulator-classes)
     * decides the premium: main type, specific model and, when the type has them, a detail model.
     *
     * @return array<string, list<string>>
     */
    private function regulatorRules(): array
    {
        if (! RegulatorMode::current()->usesAuthority()) {
            return [];
        }

        return [
            'regulator_type_id' => ['required', 'string', 'max:50'],
            'regulator_spec_id' => ['required_with:regulator_type_id', 'string', 'max:50'],
            'regulator_detail_id' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * The attributes to save: the class ids become the catalog snapshot (names from the authority).
     *
     * @return array<string, mixed>
     */
    public function vehicleData(): array
    {
        $data = $this->safe()->except(['regulator_type_id', 'regulator_spec_id', 'regulator_detail_id']);

        if (! $this->filled('regulator_type_id')) {
            return $data;
        }

        try {
            $class = app(RegulatorCatalog::class)->classify(
                (string) $this->validated('regulator_type_id'),
                (string) $this->validated('regulator_spec_id'),
                $this->validated('regulator_detail_id'),
            );
        } catch (LisaException $exception) {
            throw RegulatorErrors::forCustomer($exception);
        }

        $payload = array_key_exists('payload_tons', $data) ? $data['payload_tons'] : $this->route('vehicle')?->payload_tons;

        // Goods vehicles (type 7, 0 for a head tractor) and trailers (type 9, more than 0) declare their load.
        if (RegulatorCatalog::needsTonnage($class['type']['number'])
            && ($payload === null || $payload === '' || ($class['type']['number'] === 9 && (float) $payload <= 0))) {
            throw ValidationException::withMessages(['payload_tons' => __('messages.regulator.tonnage_required')]);
        }

        return $data + ['regulator_class' => $class];
    }
}
