<?php

namespace App\Http\Requests\Quote;

use App\Enums\TravelZone;
use App\Http\Requests\ApiRequest;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/** The price calculator: the trip and each traveller's date of birth (their age sets the partner's price). */
class TravelEstimateRequest extends ApiRequest
{
    protected function numericInputs(): array
    {
        return ['days'];
    }

    public function rules(): array
    {
        return [
            'zone' => ['required', Rule::enum(TravelZone::class)],
            'days' => ['required', 'integer', 'min:1', 'max:366'],
            'birth_dates' => ['required', 'array', 'min:1', 'max:'.config('insurance.travel.max_travellers')],
            'birth_dates.*' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
        ];
    }

    public function zone(): TravelZone
    {
        return TravelZone::from($this->validated('zone'));
    }

    /** @return list<CarbonImmutable> */
    public function birthDates(): array
    {
        return array_map(fn (string $date) => CarbonImmutable::parse($date), array_values($this->validated('birth_dates')));
    }
}
