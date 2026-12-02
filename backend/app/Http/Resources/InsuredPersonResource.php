<?php

namespace App\Http\Resources;

use App\Models\InsuredPerson;
use App\Support\Country;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InsuredPerson */
class InsuredPersonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'surname' => $this->surname,
            // Three names and surname, for lists and the policy.
            'name' => $this->displayName(),
            'gender' => $this->gender?->toArray(),
            'nationality' => Country::toArray($this->nationality),
            'relationship' => $this->relationship?->toArray(),
            'birth_date' => $this->birth_date->toDateString(),
            'birth_place' => $this->birth_place,
            'age' => $this->ageInYears(),
            'passport_no' => $this->passport_no,
            'national_id' => $this->national_id,
        ];
    }
}
