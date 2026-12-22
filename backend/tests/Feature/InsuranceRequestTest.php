<?php

namespace Tests\Feature;

use App\Enums\InsuranceProduct;
use App\Enums\InsuranceRequestStatus;
use App\Models\InsuranceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InsuranceRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests exercise switched-off products too.
        config(['products.offered' => array_column(InsuranceProduct::cases(), 'value')]);

        $this->travelTo(CarbonImmutable::parse('2026-11-24 10:00:00'));
        Storage::fake((string) config('insurance.uploads.disk'));
        $this->customer = $this->customer();
    }

    public function test_customer_requests_a_quote_with_documents(): void
    {
        $this->actingAsUser($this->customer)
            ->post('/api/v1/requests', [
                'product' => 'medical_liability',
                'kind' => 'quote',
                'answers' => [
                    'specialty' => 'dentistry',
                    'workplace' => 'عيادة خاصة - بنغازي',
                    'coverage_limit' => '٥٠٠٠٠٠',
                    'unknown_field' => 'ignored',
                ],
                'notes' => 'عيادة بطبيبين',
                'documents' => [
                    'practice_license' => UploadedFile::fake()->create('license.pdf', 120, 'application/pdf'),
                    'not_a_document_key' => UploadedFile::fake()->image('x.jpg'),
                ],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.request_no', 'REQ-2026-000001')
            ->assertJsonPath('data.product.value', 'medical_liability')
            ->assertJsonPath('data.product.label', 'المسؤولية الطبية - فردي')
            ->assertJsonPath('data.kind.value', 'quote')
            ->assertJsonPath('data.status.value', 'SUBMITTED')
            ->assertJsonPath('data.can_cancel', true)
            ->assertJsonPath('data.details.0.label', 'التخصص')
            // Stored as the option code, shown as its label.
            ->assertJsonPath('data.details.0.value', 'طب الأسنان')
            ->assertJsonPath('data.details.2.key', 'coverage_limit')
            ->assertJsonPath('data.details.2.value', '500000')
            ->assertJsonCount(3, 'data.details')
            ->assertJsonCount(1, 'data.documents')
            ->assertJsonPath('data.documents.0.label', 'ترخيص مزاولة المهنة')
            ->assertJsonMissingPath('data.documents.0.url');

        $request = InsuranceRequest::query()->sole();
        $this->assertSame('dentistry', $request->details['specialty']);
        Storage::disk((string) config('insurance.uploads.disk'))->assertExists($request->documents()->sole()->path);
    }

    public function test_a_specialty_must_be_one_of_the_list(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', [
                'product' => 'medical_liability',
                'kind' => 'quote',
                'answers' => ['specialty' => 'طب الأسنان', 'workplace' => 'عيادة خاصة'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.specialty']);
    }

    public function test_an_older_request_with_a_typed_specialty_still_reads_as_typed(): void
    {
        $old = InsuranceRequest::factory()->for($this->customer)->create([
            'details' => ['specialty' => 'طب الأسنان', 'workplace' => 'عيادة خاصة'],
        ]);

        $this->actingAsUser($this->customer)
            ->getJson("/api/v1/requests/{$old->id}")
            ->assertOk()
            ->assertJsonPath('data.details.0.value', 'طب الأسنان');
    }

    public function test_a_facility_requests_group_medical_liability(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', [
                'product' => 'medical_liability_group',
                'kind' => 'issue',
                'answers' => [
                    'entity_name' => 'مصحة الشفاء',
                    'doctors_count' => '٢٤',
                    'surgeons_count' => '6',
                    'foreign_doctors_count' => '0',
                    'coverage_years' => '2',
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.product.label', 'المسؤولية الطبية - جماعي')
            ->assertJsonCount(5, 'data.details')
            ->assertJsonPath('data.details.0.value', 'مصحة الشفاء')
            ->assertJsonPath('data.details.1.label', 'عدد الأطباء')
            ->assertJsonPath('data.details.1.value', '24')
            ->assertJsonPath('data.details.3.label', 'عدد الأطباء الأجانب')
            ->assertJsonPath('data.details.3.value', '0')
            ->assertJsonPath('data.details.4.label', 'مدة التغطية')
            ->assertJsonPath('data.details.4.value', 'سنتان');

        $details = InsuranceRequest::query()->sole()->details;
        $this->assertSame('2', $details['coverage_years']);
        $this->assertSame(24, $details['doctors_count']);
    }

    public function test_group_cover_is_one_two_or_three_years_and_needs_every_count(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', [
                'product' => 'medical_liability_group',
                'kind' => 'quote',
                'answers' => ['entity_name' => 'مركز طبي', 'doctors_count' => 0, 'coverage_years' => '5'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'answers.doctors_count',
                'answers.surgeons_count',
                'answers.foreign_doctors_count',
                'answers.coverage_years',
            ]);
    }

    public function test_vehicle_answers_are_stored_as_a_readable_snapshot(): void
    {
        $vehicle = Vehicle::factory()->for($this->customer)->create([
            'make' => 'Toyota', 'model' => 'Hilux', 'year' => 2019, 'plate_no' => '7-334519',
        ]);

        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', [
                'product' => 'orange_card',
                'kind' => 'issue',
                'answers' => [
                    'vehicle' => $vehicle->id,
                    'destination_country' => 'تونس',
                    'travel_date' => '2026-12-10',
                    'duration_days' => 30,
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.details.0.value', 'Toyota Hilux 2019 · 7-334519');
    }

    public function test_another_customers_vehicle_cannot_be_used(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', [
                'product' => 'orange_card',
                'kind' => 'issue',
                'answers' => [
                    'vehicle' => Vehicle::factory()->create()->id,
                    'destination_country' => 'تونس',
                    'travel_date' => '2026-12-10',
                    'duration_days' => 30,
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.vehicle']);
    }

    public function test_required_fields_follow_the_product_definition(): void
    {
        $errors = $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', [
                'product' => 'foreign_workers',
                'kind' => 'issue',
                'answers' => ['workers_count' => 0],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.workers_count', 'answers.nationality', 'answers.employer_name'])
            ->json('errors');

        // Field names come from the product catalog, not the raw keys.
        $this->assertStringContainsString('الجنسية', $errors['answers.nationality'][0]);
    }

    public function test_instant_products_cannot_be_requested(): void
    {
        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/requests', ['product' => 'motor', 'kind' => 'issue'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product']);
    }

    public function test_customer_lists_views_and_cancels_their_requests(): void
    {
        $mine = InsuranceRequest::factory()->for($this->customer)->create();
        InsuranceRequest::factory()->create();

        $this->actingAsUser($this->customer)
            ->getJson('/api/v1/requests')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson("/api/v1/requests/{$mine->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'CANCELLED')
            ->assertJsonPath('data.can_cancel', false);

        $this->postJson("/api/v1/requests/{$mine->id}/cancel")->assertUnprocessable();
    }

    public function test_other_customers_requests_are_private(): void
    {
        $other = InsuranceRequest::factory()->status(InsuranceRequestStatus::InReview)->create();

        $this->actingAsUser($this->customer)->getJson("/api/v1/requests/{$other->id}")->assertForbidden();
        $this->postJson("/api/v1/requests/{$other->id}/cancel")->assertForbidden();
    }
}
