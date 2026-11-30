<?php

namespace App\Http\Requests\Quote;

use App\Http\Requests\ApiRequest;
use App\Services\Regulator\RegulatorMode;

class EstimateQuoteRequest extends ApiRequest
{
    protected function numericInputs(): array
    {
        return ['manufacture_year', 'engine_cc', 'seats', 'payload_tons'];
    }

    public function rules(): array
    {
        // With the authority linked, the compulsory premium follows its vehicle class (and seats / tonnage).
        $official = RegulatorMode::current()->usesAuthority();
        $tariffInput = $official ? 'required_without:regulator_type_id' : 'required';

        return [
            'regulator_type_id' => [$official ? 'required_without:manufacture_year' : 'prohibited', 'string', 'max:50'],
            'regulator_spec_id' => ['required_with:regulator_type_id', 'string', 'max:50'],
            'regulator_detail_id' => ['nullable', 'string', 'max:50'],
            'seats' => ['nullable', 'integer', 'between:0,100'],
            'payload_tons' => ['nullable', 'numeric', 'between:0,1000'],
            'manufacture_year' => [
                $tariffInput,
                'integer',
                'between:'.config('insurance.validation.min_vehicle_year').','.(now()->year + 1),
            ],
            'engine_cc' => [$tariffInput, 'integer', 'between:50,10000'],
            // Defaults to the compulsory (mandatory) coverage.
            'coverage_type_id' => ['nullable', 'integer', 'exists:coverage_types,id'],
        ];
    }
}
