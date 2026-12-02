<?php

namespace Tests\Feature;

use App\Enums\InsuranceProduct;
use App\Models\InsuredPerson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsuredPersonTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests exercise switched-off products too.
        config(['products.offered' => array_column(InsuranceProduct::cases(), 'value')]);

        $this->customer = $this->customer();
    }

    /** @return array<string, mixed> */
    private function passport(array $overrides = []): array
    {
        return [
            'full_name' => 'سارة محمد علي',
            'surname' => 'الشريف',
            'gender' => 'female',
            'nationality' => 'LY',
            'birth_date' => '1991-09-03',
            'birth_place' => 'بنغازي',
            'passport_no' => 'LY9021AB',
            ...$overrides,
        ];
    }

    public function test_the_form_lists_genders_and_nationalities_libya_first(): void
    {
        $this->actingAsUser($this->customer)
            ->getJson('/api/v1/persons/options')
            ->assertOk()
            ->assertJsonPath('data.genders', [['value' => 'male', 'label' => 'ذكر'], ['value' => 'female', 'label' => 'أنثى']])
            ->assertJsonPath('data.nationalities.0', ['value' => 'LY', 'label' => 'ليبيا'])
            ->assertJsonPath('data.nationalities.1', ['value' => 'EG', 'label' => 'مصر'])
            ->assertJsonPath('data.default_nationality', 'LY');

        $this->assertGreaterThan(190, count($this->getJson('/api/v1/persons/options')->json('data.nationalities')));
    }

    public function test_customer_adds_a_person_with_their_passport_details(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/persons', $this->passport([
                'full_name' => '  سارة   محمد  علي ',
                'nationality' => 'tn',
                'passport_no' => 'ly 90 21 ab',
                'national_id' => '٢١٩٩١٠٠٠٠٠٠١',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.full_name', 'سارة محمد علي')
            ->assertJsonPath('data.surname', 'الشريف')
            ->assertJsonPath('data.name', 'سارة محمد علي الشريف')
            ->assertJsonPath('data.gender', ['value' => 'female', 'label' => 'أنثى'])
            ->assertJsonPath('data.nationality', ['value' => 'TN', 'label' => 'تونس'])
            ->assertJsonPath('data.birth_place', 'بنغازي')
            ->assertJsonPath('data.relationship', null)
            ->assertJsonPath('data.passport_no', 'LY9021AB')
            ->assertJsonPath('data.national_id', '219910000001');

        $this->assertDatabaseHas('insured_persons', ['user_id' => $this->customer->id, 'full_name' => 'سارة محمد علي', 'surname' => 'الشريف']);
    }

    public function test_customer_lists_only_their_own_persons(): void
    {
        InsuredPerson::factory()->count(2)->for($this->customer)->create();
        InsuredPerson::factory()->create();

        $this->actingAsUser($this->customer)
            ->getJson('/api/v1/persons')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_customer_updates_and_deletes_a_person(): void
    {
        $person = InsuredPerson::factory()->for($this->customer)->create();

        $this->actingAsUser($this->customer)
            ->putJson("/api/v1/persons/{$person->id}", $this->passport([
                'full_name' => 'يوسف أحمد سالم',
                'gender' => 'male',
                'birth_date' => '2016-02-21',
                'passport_no' => 'LY5550001',
            ]))
            ->assertOk()
            ->assertJsonPath('data.name', 'يوسف أحمد سالم الشريف')
            ->assertJsonPath('data.passport_no', 'LY5550001');

        $this->deleteJson("/api/v1/persons/{$person->id}")->assertOk();
        $this->assertModelMissing($person);
    }

    public function test_other_customers_persons_are_not_accessible(): void
    {
        $someoneElse = InsuredPerson::factory()->create();

        $this->actingAsUser($this->customer)
            ->getJson("/api/v1/persons/{$someoneElse->id}")
            ->assertForbidden();

        $this->deleteJson("/api/v1/persons/{$someoneElse->id}")->assertForbidden();
        $this->assertModelExists($someoneElse);
    }

    public function test_validation(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/persons', [
                'full_name' => 'س',
                'gender' => 'other',
                'nationality' => 'XX',
                'relationship' => 'cousin',
                'birth_date' => now()->addDay()->toDateString(),
                'passport_no' => '12',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'surname', 'gender', 'nationality', 'birth_place', 'relationship', 'birth_date', 'passport_no']);

        // The passport is required now (travel insurance only).
        $this->postJson('/api/v1/persons', $this->passport(['passport_no' => null]))->assertJsonValidationErrors('passport_no');
    }
}
