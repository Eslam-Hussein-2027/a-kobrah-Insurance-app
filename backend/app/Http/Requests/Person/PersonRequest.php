<?php

namespace App\Http\Requests\Person;

use App\Enums\Gender;
use App\Enums\PersonRelationship;
use App\Http\Requests\ApiRequest;
use App\Services\Travel\EuroAssistMode;
use App\Support\Country;
use App\Support\Digits;
use Illuminate\Validation\Rule;

/** Create and update an insured person (all fields are sent each time). */
class PersonRequest extends ApiRequest
{
    protected function numericInputs(): array
    {
        return ['national_id'];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (is_string($this->input('passport_no'))) {
            $this->merge([
                'passport_no' => strtoupper((string) Digits::toWestern(str_replace(' ', '', $this->input('passport_no')))) ?: null,
            ]);
        }

        foreach (['full_name', 'surname', 'birth_place'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => preg_replace('/\s+/u', ' ', trim($this->input($field)))]);
            }
        }

        if (is_string($this->input('nationality'))) {
            $this->merge(['nationality' => strtoupper(trim($this->input('nationality')))]);
        }
    }

    public function rules(): array
    {
        // Euro Assist prints the passport names on the certificate (visa applications): Latin letters.
        $latin = self::latinNamesRequired() ? ['regex:/^[A-Za-z][A-Za-z .\'\-]*$/'] : [];

        return [
            // As on the passport: the three names, then the surname (اللقب).
            'full_name' => ['required', 'string', 'min:3', 'max:100', ...$latin],
            'surname' => ['required', 'string', 'min:2', 'max:60', ...$latin],
            'gender' => ['required', Rule::enum(Gender::class)],
            'nationality' => ['required', 'string', Rule::in(Country::codes())],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'birth_place' => ['required', 'string', 'min:2', 'max:100'],
            'passport_no' => ['required', 'string', 'regex:/^[A-Z0-9]{5,20}$/'],
            'relationship' => ['nullable', Rule::enum(PersonRelationship::class)],
            'national_id' => ['nullable', 'string', 'regex:'.config('insurance.validation.national_id_regex')],
        ];
    }

    /** With the Euro Assist link on, names are written in English letters as in the passport. */
    public static function latinNamesRequired(): bool
    {
        return EuroAssistMode::current()->pricesAtProvider();
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => __('messages.euroassist.latin_names'),
            'surname.regex' => __('messages.euroassist.latin_names'),
        ];
    }

    /**
     * Full replacement: optional documents left out of the form are cleared.
     *
     * @return array<string, mixed>
     */
    public function personData(): array
    {
        return array_merge(['national_id' => null, 'relationship' => null], $this->validated());
    }
}
