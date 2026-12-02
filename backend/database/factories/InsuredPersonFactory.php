<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\PersonRelationship;
use App\Models\InsuredPerson;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InsuredPerson>
 */
class InsuredPersonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'full_name' => fake('ar_SA')->firstName().' '.fake('ar_SA')->firstName().' '.fake('ar_SA')->firstName(),
            'surname' => fake('ar_SA')->lastName(),
            'gender' => Gender::Male,
            'nationality' => 'LY',
            'relationship' => PersonRelationship::Self,
            'birth_date' => fake()->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'birth_place' => 'بنغازي',
            'passport_no' => strtoupper(fake()->unique()->bothify('??######')),
            'national_id' => null,
        ];
    }
}
