<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\PolicyStatus;
use App\Enums\RegulatorStatus;
use App\Jobs\IssueRegulatorPolicy;
use App\Models\CoverageType;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Regulator\Lisa\LisaClient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The link with the Insurance Supervisory Authority (LISA API), against a fake of its server.
 */
class RegulatorTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://in.eidc.gov.ly/api/';

    private const OFFICIAL_NO = 'LISA-YH4P-C5XC-M45R-X2VV';

    private const OFFICIAL_ID = '9f4b1a2e-5e5d-4f78-9bd7-6f31d2e0a812';

    /** @var list<string> "METHOD /path" of every call to the authority */
    private array $calls = [];

    /** What POST /create answers: a response, or a closure that throws. */
    private mixed $createAnswer = null;

    /** What POST /inquiry and GET /serial-codes/stats answer instead of the defaults. */
    private mixed $inquiryAnswer = null;

    private mixed $statsAnswer = null;

    /** What GET /policies lists. */
    private array $listed = [];

    private int $unusedCodes = 2869;

    private User $customer;

    private CoverageType $compulsory;

    protected function setUp(): void
    {
        parent::setUp();

        // 10:00 UTC = 12:00 in Libya: the earliest start is 2 June.
        $this->travelTo(CarbonImmutable::parse('2026-06-01 10:00:00'));
        $this->seedPricing();
        Storage::fake('local');

        config([
            // Live issuing needs real payments (office payments are used below).
            'payments.default' => 'dpay',
            'payments.gateways.dpay.sandbox' => false,
            'insurance.regulator.mode' => 'inquiry',
            'insurance.regulator.base_url' => 'https://in.eidc.gov.ly',
            'insurance.regulator.api_key' => 'msk_test_key',
        ]);

        $this->customer = $this->customer();
        $this->compulsory = CoverageType::query()->where('code', CoverageType::THIRD_PARTY)->firstOrFail();
        $this->fakeAuthority();
    }

    // ------------------------------------------------------------------ Catalog and vehicles

    public function test_vehicle_options_list_the_authoritys_active_types(): void
    {
        $this->actingAsUser($this->customer)->getJson('/api/v1/vehicles/options')
            ->assertOk()
            ->assertJsonPath('data.regulator.available', true)
            ->assertJsonCount(2, 'data.regulator.types') // the deactivated type is left out
            ->assertJsonPath('data.regulator.types.0', ['value' => 'T-PRIVATE', 'label' => 'سيارات خاصة', 'number' => 1, 'needs_tonnage' => false])
            ->assertJsonPath('data.regulator.types.1.needs_tonnage', true);

        $this->getJson('/api/v1/vehicles/regulator-classes/T-PRIVATE')
            ->assertOk()
            ->assertJsonPath('data.specs', [['value' => 'S-5', 'label' => 'حتى 5 ركاب'], ['value' => 'S-8', 'label' => 'من 6 إلى 8 ركاب']])
            ->assertJsonPath('data.details', []);

        // One key exchange, and the catalog comes from the cache the second time.
        $this->getJson('/api/v1/vehicles/options')->assertOk();
        $this->assertSame(1, $this->callCount('POST /api/auth/token'));
        $this->assertSame(1, $this->callCount('GET /api/insurances/compulsory/get-type-vehicles'));
    }

    public function test_without_the_link_the_options_have_no_regulator_types(): void
    {
        config(['insurance.regulator.mode' => 'off']);

        $this->actingAsUser($this->customer)->getJson('/api/v1/vehicles/options')
            ->assertOk()
            ->assertJsonPath('data.regulator', null);

        $this->assertSame([], $this->calls);
    }

    public function test_a_vehicle_keeps_its_official_class_with_the_authoritys_names(): void
    {
        $this->actingAsUser($this->customer)->postJson('/api/v1/vehicles', $this->vehiclePayload([
            'regulator_type_id' => 'T-PRIVATE',
            'regulator_spec_id' => 'S-5',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.regulator_class.type', ['value' => 'T-PRIVATE', 'label' => 'سيارات خاصة'])
            ->assertJsonPath('data.regulator_class.spec', ['value' => 'S-5', 'label' => 'حتى 5 ركاب'])
            ->assertJsonPath('data.regulator_class.detail', null)
            ->assertJsonPath('data.details_complete', true);

        $this->assertSame(
            ['type' => ['id' => 'T-PRIVATE', 'number' => 1, 'name' => 'سيارات خاصة'], 'spec' => ['id' => 'S-5', 'name' => 'حتى 5 ركاب'], 'detail' => null],
            Vehicle::query()->sole()->regulator_class,
        );
    }

    public function test_a_vehicle_class_must_exist_and_trailers_declare_their_tonnage(): void
    {
        $this->actingAsUser($this->customer);

        $this->postJson('/api/v1/vehicles', $this->vehiclePayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('regulator_type_id');

        $this->postJson('/api/v1/vehicles', $this->vehiclePayload(['regulator_type_id' => 'T-PRIVATE', 'regulator_spec_id' => 'S-NOPE']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('regulator_spec_id');

        $this->postJson('/api/v1/vehicles', $this->vehiclePayload(['regulator_type_id' => 'T-TRAILER', 'regulator_spec_id' => 'S-TR']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payload_tons');

        $this->postJson('/api/v1/vehicles', $this->vehiclePayload([
            'regulator_type_id' => 'T-TRAILER',
            'regulator_spec_id' => 'S-TR',
            'payload_tons' => 12.5,
        ]))->assertCreated();
    }

    public function test_older_vehicles_must_get_a_class_before_a_new_policy(): void
    {
        $vehicle = Vehicle::factory()->for($this->customer)->create();

        $this->assertFalse($vehicle->hasRegistrationDetails());

        $this->actingAsUser($this->customer)->postJson('/api/v1/policies', [
            'vehicle_id' => $vehicle->id,
            'coverage_type_id' => $this->compulsory->id,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.vehicle.details_missing'));
    }

    // ------------------------------------------------------------------ Prices

    public function test_quotes_are_the_authoritys_official_premium(): void
    {
        $vehicle = $this->classifiedVehicle();

        // The policy is printed in Arabic whatever the customer's language.
        $this->withHeader('Accept-Language', 'en')
            ->actingAsUser($this->customer)
            ->postJson('/api/v1/quotes', ['vehicle_id' => $vehicle->id, 'coverage_type_id' => $this->compulsory->id])
            ->assertOk()
            ->assertJsonPath('data.official', true)
            ->assertJsonPath('data.net_premium', '87.00')
            ->assertJsonPath('data.fees.0', ['key' => 'tax', 'label' => 'Tax', 'amount' => '1.00'])
            ->assertJsonPath('data.fees.1.amount', '0.435')
            ->assertJsonPath('data.fees.2.amount', '0.25')
            ->assertJsonPath('data.fees.3.amount', '10.00')
            ->assertJsonPath('data.premium', '98.685');

        $body = $this->sentTo('POST /api/insurances/compulsory/inquiry');
        $this->assertSame('2026-06-02T00:00:00+02:00', $body['fromNoonOf']);
        $this->assertSame(365, $body['dayOfCarType']);
        $this->assertSame('T-PRIVATE', $body['typeVechicleId']);
        $this->assertSame('S-5', $body['typeVechicle2Id']);
        $this->assertArrayNotHasKey('typeVechicle3Id', $body);
        $this->assertSame('سيارات خاصة', $body['typeOfVehicle']);
        $this->assertSame('خاصة', $body['purposeLicense']);
        $this->assertSame('أبيض', $body['color']);
        $this->assertSame($vehicle->plate_no, $body['plateNo']);
        $this->assertSame($vehicle->vin, $body['chassisNo']);
        $this->assertSame($this->customer->phone, $body['phoneNo']);
        $this->assertSame($this->customer->national_id, $body['nidPassport']);
        $this->assertSame('ليبي', $body['nationality']);
        $this->assertSame(5, $body['passengersNo']);
        $this->assertSame('التطبيق الإلكتروني', $body['issuerName']);
        $this->assertSame(2, $body['issuerType']);
    }

    public function test_the_price_calculator_uses_the_class_seats_and_tonnage(): void
    {
        $this->actingAsUser($this->customer)->postJson('/api/v1/quotes/estimate', [
            'regulator_type_id' => 'T-TRAILER',
            'regulator_spec_id' => 'S-TR',
            'payload_tons' => '١٢',
        ])
            ->assertOk()
            ->assertJsonPath('data.official', true)
            ->assertJsonPath('data.premium', '98.685')
            ->assertJsonPath('data.vehicle', null);

        $body = $this->sentTo('POST /api/insurances/compulsory/inquiry');
        $this->assertSame('T-TRAILER', $body['typeVechicleId']);
        $this->assertEquals(12, $body['tonnage']);
    }

    public function test_the_authoritys_refusal_is_shown_to_the_customer(): void
    {
        $vehicle = $this->classifiedVehicle();
        $this->inquiryAnswer = Http::response([
            'success' => false,
            'message' => 'لا توجد تعرفة سارية للنوع المختار.',
        ], 422);

        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/quotes', ['vehicle_id' => $vehicle->id, 'coverage_type_id' => $this->compulsory->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا توجد تعرفة سارية للنوع المختار.');
    }

    public function test_inquiry_mode_prices_officially_but_issues_here(): void
    {
        $policyId = $this->buyPolicy()
            ->assertJsonPath('data.premium', '98.685')
            ->assertJsonPath('data.start_date', '2026-06-02')
            ->assertJsonPath('data.end_date', '2027-06-02')
            ->json('data.id');

        $this->payAtOffice($policyId)->assertJsonPath('data.status.value', 'ACTIVE');

        $policy = Policy::query()->findOrFail($policyId);
        $this->assertSame('98.685', $policy->premium);
        $this->assertSame('98.685', $policy->payments()->sole()->amount);
        $this->assertSame('regulator', $policy->pricing_snapshot['source']);
        $this->assertNull($policy->regulator_policy_no);
        $this->assertSame(0, $this->callCount('POST /api/insurances/compulsory/create'));
    }

    public function test_a_policy_cannot_start_today(): void
    {
        $this->buyPolicy(['start_date' => '2026-06-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');
    }

    // ------------------------------------------------------------------ Live issuing

    public function test_a_paid_policy_is_issued_at_the_authority_with_its_number_and_pdf(): void
    {
        config(['insurance.regulator.mode' => 'live']);

        $policyId = $this->buyPolicy()->assertCreated()->json('data.id');
        $this->payAtOffice($policyId)->assertOk();

        $policy = Policy::query()->findOrFail($policyId);
        $this->assertSame(PolicyStatus::Active, $policy->status);
        $this->assertSame(RegulatorStatus::Issued, $policy->regulator_status);
        $this->assertSame(self::OFFICIAL_ID, $policy->regulator_policy_id);
        $this->assertSame(self::OFFICIAL_NO, $policy->regulator_policy_no);
        $this->assertSame(1, $policy->regulator_attempts);
        $this->assertNotNull($policy->issued_at);
        $this->assertSame('%PDF-1.7 official', Storage::disk('local')->get($policy->pdf_path));
        $this->assertSame(1, $this->callCount('POST /api/insurances/compulsory/create'));
        $this->assertSame('2026-06-02T00:00:00+02:00', $this->sentTo('POST /api/insurances/compulsory/create')['fromNoonOf']);

        $this->actingAsUser($this->customer)->getJson("/api/v1/policies/{$policyId}")
            ->assertOk()
            ->assertJsonPath('data.policy_no', self::OFFICIAL_NO)
            ->assertJsonPath('data.reference', 'POL-2026-000001')
            ->assertJsonPath('data.official', true)
            ->assertJsonPath('data.status.value', 'ACTIVE')
            ->assertJsonPath('data.can_download_pdf', true);

        $download = $this->get("/api/v1/policies/{$policyId}/pdf")->assertOk();
        $this->assertSame('%PDF-1.7 official', $download->streamedContent());
    }

    public function test_a_lost_pdf_is_fetched_again_from_the_authority(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);

        $policy = Policy::query()->findOrFail($policyId);
        Storage::disk('local')->delete($policy->pdf_path);

        $download = $this->actingAsUser($this->customer)->get("/api/v1/policies/{$policyId}/pdf")->assertOk();

        $this->assertSame('%PDF-1.7 official', $download->streamedContent());
        $this->assertSame(1, $this->callCount('GET /api/insurances/compulsory/policies/'.self::OFFICIAL_ID.'/reprint'));
    }

    public function test_an_unanswered_issue_is_looked_up_before_sending_again(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        Queue::fake();
        $this->createAnswer = fn () => throw new ConnectionException('cURL error 28: Operation timed out');

        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);

        $policy = Policy::query()->findOrFail($policyId);
        $this->assertSame(PolicyStatus::Issuing, $policy->status);
        $this->assertSame(RegulatorStatus::Unknown, $policy->regulator_status);
        Queue::assertPushed(IssueRegulatorPolicy::class, fn (IssueRegulatorPolicy $job) => $job->policyId === $policyId);

        // The customer sees it is being issued, without a PDF yet.
        $this->actingAsUser($this->customer)->getJson("/api/v1/policies/{$policyId}")
            ->assertJsonPath('data.status.value', 'ISSUING')
            ->assertJsonPath('data.status.label', 'قيد الإصدار')
            ->assertJsonPath('data.can_download_pdf', false)
            ->assertJsonPath('data.issuing_message', __('messages.regulator.issuing'));

        // It had reached the authority after all.
        $this->listed = [[
            'id' => self::OFFICIAL_ID,
            'policyNo' => self::OFFICIAL_NO,
            'insuredsName' => $policy->vehicle->owner_name,
            'plateNo' => $policy->vehicle->plate_no,
            'totalPremium' => 98.685,
            'fromNoonOf' => '2026-06-02T00:00:00',
            'toNoonOf' => '2027-06-02T00:00:00',
            'state' => 'جديد',
        ]];
        $this->travelTo(now()->addMinutes(5));
        $this->artisan('regulator:issue-pending')->assertSuccessful();

        $policy->refresh();
        $this->assertSame(PolicyStatus::Active, $policy->status);
        $this->assertSame(self::OFFICIAL_NO, $policy->regulator_policy_no);
        $this->assertSame(1, $this->callCount('POST /api/insurances/compulsory/create'), 'never sent twice');
    }

    public function test_an_unanswered_issue_that_never_arrived_is_sent_again(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        Queue::fake();
        $this->createAnswer = fn () => throw new ConnectionException('timed out');

        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);

        $this->createAnswer = null; // answers normally now
        $this->travelTo(now()->addMinutes(5));
        $this->artisan('regulator:issue-pending')->assertSuccessful();

        $policy = Policy::query()->findOrFail($policyId);
        $this->assertSame(PolicyStatus::Active, $policy->status);
        $this->assertSame(2, $policy->regulator_attempts);
        $this->assertSame(1, $this->callCount('GET /api/insurances/compulsory/policies'));
    }

    public function test_a_refused_policy_waits_for_an_admin_to_retry_or_refund(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        $this->createAnswer = Http::response(['success' => false, 'message' => 'لا توجد تعرفة سارية للنوع المختار.', 'transactionCode' => null, 'pdfUrl' => null], 422);

        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);

        $policy = Policy::query()->findOrFail($policyId);
        $this->assertSame(PolicyStatus::Issuing, $policy->status);
        $this->assertSame(RegulatorStatus::Failed, $policy->regulator_status);
        $this->assertSame('لا توجد تعرفة سارية للنوع المختار.', $policy->regulator_error);

        // The safety net leaves refusals alone.
        $this->travelTo(now()->addMinutes(10));
        $this->artisan('regulator:issue-pending')->assertSuccessful();
        $this->assertSame(1, $this->callCount('POST /api/insurances/compulsory/create'));

        $admin = $this->admin();
        $this->actingAsUser($admin)->getJson('/api/v1/admin/regulator')
            ->assertOk()
            ->assertJsonPath('data.mode', 'live')
            ->assertJsonPath('data.pool.unused', 2869)
            ->assertJsonPath('data.issuing', ['total' => 1, 'failed' => 1, 'unknown' => 0]);

        $this->getJson("/api/v1/admin/policies/{$policyId}")
            ->assertJsonPath('data.regulator.status.value', 'failed')
            ->assertJsonPath('data.regulator.error', 'لا توجد تعرفة سارية للنوع المختار.')
            ->assertJsonPath('data.regulator.can_retry', true)
            ->assertJsonPath('data.regulator.can_refund', true);

        // The tariff was fixed at the authority: retry.
        $this->createAnswer = null;
        $this->postJson("/api/v1/admin/policies/{$policyId}/regulator/retry")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'ACTIVE')
            ->assertJsonPath('data.regulator.policy_no', self::OFFICIAL_NO);
    }

    public function test_an_admin_can_refund_a_policy_the_authority_refused(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        $this->createAnswer = Http::response(['success' => false, 'message' => 'مرفوض'], 422);
        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);

        $this->actingAsUser($this->admin())->postJson("/api/v1/admin/policies/{$policyId}/regulator/refund")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'CANCELLED');

        $payment = Policy::query()->findOrFail($policyId)->payments()->sole();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertTrue($payment->requires_refund);
    }

    public function test_an_issued_policy_can_be_cancelled_at_the_authority_within_a_day(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);
        $admin = $this->admin();

        $this->actingAsUser($admin)->getJson("/api/v1/admin/policies/{$policyId}")
            ->assertJsonPath('data.regulator.can_cancel', true);

        $this->postJson("/api/v1/admin/policies/{$policyId}/regulator/cancel", ['reason' => 'خطأ في رقم اللوحة'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'CANCELLED')
            ->assertJsonPath('data.regulator.status.value', 'cancelled');

        $this->assertSame(['policyId' => self::OFFICIAL_ID, 'reason' => 'خطأ في رقم اللوحة'], $this->sentTo('POST /api/insurances/compulsory/cancel'));
        $this->assertTrue(Policy::query()->findOrFail($policyId)->payments()->sole()->requires_refund);
    }

    public function test_the_authority_does_not_cancel_after_its_grace_period(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId);

        $this->travelTo(now()->addHours(25));

        $this->actingAsUser($this->admin())
            ->postJson("/api/v1/admin/policies/{$policyId}/regulator/cancel", ['reason' => 'متأخر'])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.regulator.cancel_grace_over', ['hours' => 24]));

        $this->assertSame(0, $this->callCount('POST /api/insurances/compulsory/cancel'));
    }

    public function test_live_issuing_is_refused_while_payments_are_a_test(): void
    {
        config(['insurance.regulator.mode' => 'live', 'payments.gateways.dpay.sandbox' => true]);

        $policyId = $this->buyPolicy()->json('data.id');
        $this->payAtOffice($policyId)->assertJsonPath('data.status.value', 'ACTIVE');

        $this->assertNull(Policy::query()->findOrFail($policyId)->regulator_policy_no);
        $this->assertSame(0, $this->callCount('POST /api/insurances/compulsory/create'));

        $this->actingAsUser($this->admin())->getJson('/api/v1/admin/regulator')
            ->assertJsonPath('data.live_blocked_by_test_payments', true);
    }

    public function test_sales_stop_when_the_pool_of_codes_is_empty(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        $this->unusedCodes = 0;

        $this->buyPolicy()
            ->assertStatus(503)
            ->assertJsonPath('message', __('messages.regulator.pool_empty'));
    }

    // ------------------------------------------------------------------ Unified policy

    public function test_the_unified_policy_is_the_official_premium_plus_its_addition(): void
    {
        $vehicle = $this->classifiedVehicle();

        $this->actingAsUser($this->customer)
            ->postJson('/api/v1/quotes', ['vehicle_id' => $vehicle->id, 'coverage_type_id' => $this->unified()->id])
            ->assertOk()
            ->assertJsonPath('data.official', true)
            ->assertJsonPath('data.coverage_type.code', CoverageType::UNIFIED)
            ->assertJsonPath('data.net_premium', '87.00')
            ->assertJsonPath('data.fees.4', ['key' => 'unified', 'label' => 'إضافة الوثيقة الموحدة', 'amount' => '100.00'])
            ->assertJsonPath('data.premium', '198.685');

        $this->postJson('/api/v1/quotes/estimate', [
            'regulator_type_id' => 'T-PRIVATE',
            'regulator_spec_id' => 'S-5',
            'coverage_type_id' => $this->unified()->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.premium', '198.685');
    }

    public function test_a_paid_unified_policy_keeps_the_company_number_and_is_not_issued_at_the_authority(): void
    {
        config(['insurance.regulator.mode' => 'live']);
        // Not issued at the authority: its pool of codes does not matter.
        $this->unusedCodes = 0;

        $policyId = $this->buyPolicy(['coverage_type_id' => $this->unified()->id])
            ->assertCreated()
            ->assertJsonPath('data.product.value', 'unified_motor')
            ->assertJsonPath('data.title', 'وثيقة تأمين المركبات الآلية الموحدة')
            ->assertJsonPath('data.premium', '198.685')
            ->assertJsonPath('data.end_date', '2027-06-02')
            ->json('data.id');

        $this->payAtOffice($policyId)->assertJsonPath('data.status.value', 'ACTIVE');

        $policy = Policy::query()->findOrFail($policyId);
        $this->assertNull($policy->regulator_policy_no);
        $this->assertNull($policy->regulator_status);
        $this->assertSame('POL-2026-000001', $policy->displayNumber());
        $this->assertSame(0, $this->callCount('POST /api/insurances/compulsory/create'));
    }

    public function test_a_vehicle_with_compulsory_cover_cannot_also_get_the_unified_policy_for_the_same_period(): void
    {
        $vehicle = $this->classifiedVehicle();
        $buy = fn (CoverageType $cover) => $this->actingAsUser($this->customer)->postJson('/api/v1/policies', [
            'vehicle_id' => $vehicle->id,
            'coverage_type_id' => $cover->id,
        ]);

        $this->payAtOffice($buy($this->compulsory)->assertCreated()->json('data.id'));

        $buy($this->unified())
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.policy.overlap'));
    }

    // ------------------------------------------------------------------ Client

    public function test_the_token_is_cached_and_renewed_once_when_refused(): void
    {
        $client = app(LisaClient::class);

        $client->serialStats();
        $client->serialStats();
        $this->assertSame(1, $this->callCount('POST /api/auth/token'));

        // The cached JWT was revoked: one renewal, then the call goes through.
        $this->statsAnswer = fn () => $this->callCount('GET /api/insurances/compulsory/serial-codes/stats') === 3
            ? Http::response('', 401)
            : Http::response($this->stats());

        $this->assertSame(2869, $client->serialStats()->unused);
        $this->assertSame(2, $this->callCount('POST /api/auth/token'));
    }

    public function test_the_check_command_reports_the_key_pool_and_types(): void
    {
        $this->artisan('regulator:check')
            ->expectsOutputToContain('API key: accepted')
            ->expectsOutputToContain('Policy codes: 2869 available of 5000')
            ->expectsOutputToContain('سيارات خاصة')
            ->assertSuccessful();

        config(['insurance.regulator.api_key' => null]);
        $this->app->forgetInstance(LisaClient::class);
        $this->artisan('regulator:check')->expectsOutputToContain('REGULATOR_API_KEY is not set')->assertFailed();
    }

    // ------------------------------------------------------------------ Helpers

    private function buyPolicy(array $overrides = []): TestResponse
    {
        $vehicle = $this->classifiedVehicle();

        return $this->actingAsUser($this->customer)->postJson('/api/v1/policies', [
            'vehicle_id' => $vehicle->id,
            'coverage_type_id' => $this->compulsory->id,
            ...$overrides,
        ]);
    }

    private function unified(): CoverageType
    {
        return CoverageType::query()->where('code', CoverageType::UNIFIED)->firstOrFail();
    }

    private function payAtOffice(int $policyId): TestResponse
    {
        return $this->actingAsUser($this->admin())
            ->postJson("/api/v1/admin/policies/{$policyId}/confirm-office-payment", ['reference' => 'RCPT-1']);
    }

    private function classifiedVehicle(): Vehicle
    {
        return Vehicle::factory()->for($this->customer)->create([
            'color' => 'white',
            'seats' => 5,
            'regulator_class' => [
                'type' => ['id' => 'T-PRIVATE', 'number' => 1, 'name' => 'سيارات خاصة'],
                'spec' => ['id' => 'S-5', 'name' => 'حتى 5 ركاب'],
                'detail' => null,
            ],
        ]);
    }

    private function vehiclePayload(array $overrides = []): array
    {
        return [
            'owner_name' => 'أحمد الشريف',
            'owner_address' => 'بنغازي - الفويهات',
            'plate_no' => '5-123456',
            'vin' => 'JTDBR32E720123456',
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2020,
            'engine_cc' => 1600,
            'horsepower' => 12,
            'color' => 'white',
            'country_of_origin' => 'japan',
            'license_purpose' => 'private',
            'seats' => 5,
            'licensing_authority' => 'benghazi',
            ...$overrides,
        ];
    }

    private function stats(): array
    {
        return [
            'totalCount' => 5000,
            'usedCount' => 5000 - $this->unusedCodes,
            'unusedCount' => $this->unusedCodes,
            'activeCount' => 2120,
            'cancelledCount' => 11,
        ];
    }

    /**
     * A fake of the authority's server that records every call. Named answers can be replaced.
     */
    private function fakeAuthority(): void
    {
        Http::fake(function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $this->calls[] = $request->method().' '.$path;
            $answer = fn (mixed $given, callable $default) => match (true) {
                $given instanceof \Closure => $given($request),
                $given !== null => $given,
                default => $default(),
            };

            if ($path !== '/api/auth/token' && ! str_starts_with($path, '/pdfs/')) {
                $this->assertSame(['Bearer jwt-'.$this->callCount('POST /api/auth/token')], $request->header('Authorization'));
            }

            $specs = [
                'T-PRIVATE' => [
                    ['id' => 'S-8', 'typeVehicleId' => 'T-PRIVATE', 'number' => 2, 'specVehicle' => 'من 6 إلى 8 ركاب', 'premiumYear' => 120],
                    ['id' => 'S-5', 'typeVehicleId' => 'T-PRIVATE', 'number' => 1, 'specVehicle' => 'حتى 5 ركاب', 'premiumYear' => 87],
                ],
                'T-TRAILER' => [['id' => 'S-TR', 'typeVehicleId' => 'T-TRAILER', 'number' => 1, 'specVehicle' => 'مقطورة', 'premiumYear' => 87]],
            ];

            return match (true) {
                $path === '/api/auth/token' => $request->header('X-API-Key') === ['msk_test_key']
                    ? Http::response(['accessToken' => 'jwt-'.$this->callCount('POST /api/auth/token'), 'tokenType' => 'Bearer', 'expiresIn' => 3600, 'userName' => 'alarabia', 'userId' => 'u-1'])
                    : Http::response('Invalid or expired API Key.', 401),
                $path === '/api/insurances/compulsory/get-type-vehicles' => Http::response([
                    ['id' => 'T-TRAILER', 'number' => 9, 'typeVehicle' => 'مقطورات', 'isDeactivate' => false],
                    ['id' => 'T-PRIVATE', 'number' => 1, 'typeVehicle' => 'سيارات خاصة', 'isDeactivate' => false],
                    ['id' => 'T-OLD', 'number' => 4, 'typeVehicle' => 'نوع ملغى', 'isDeactivate' => true],
                ]),
                $path === '/api/insurances/compulsory/get-spec-vehicles' => isset($specs[$query['typeId'] ?? ''])
                    ? Http::response($specs[$query['typeId']])
                    : Http::response('No specific vehicles found for type ID: '.($query['typeId'] ?? ''), 404),
                $path === '/api/insurances/compulsory/get-detail-vehicles' => Http::response([]),
                $path === '/api/insurances/compulsory/inquiry' => $answer($this->inquiryAnswer, fn () => Http::response([
                    'success' => true,
                    'message' => 'OK',
                    'netPremium' => 87,
                    'tax' => 1.0,
                    'supervisionFees' => 0.435,
                    'stamp' => 0.25,
                    'issuingFees' => 10,
                    'totalPremium' => 98.685,
                    'fromNoonOf' => $request['fromNoonOf'],
                    'toNoonOf' => '2027-06-02T00:00:00+02:00',
                    'warnings' => null,
                ])),
                $path === '/api/insurances/compulsory/create' => $answer($this->createAnswer, fn () => Http::response([
                    'success' => true,
                    'message' => 'Policy created and PDF generated successfully.',
                    'policyId' => self::OFFICIAL_ID,
                    'transactionCode' => self::OFFICIAL_NO,
                    'pdfUrl' => 'https://in.eidc.gov.ly/pdfs/policies/'.self::OFFICIAL_NO.'/first.pdf',
                    'warnings' => null,
                ])),
                $path === '/api/insurances/compulsory/policies' => Http::response([
                    'items' => $this->listed,
                    'pageNumber' => 1,
                    'pageSize' => 50,
                    'totalPages' => 1,
                    'totalCount' => count($this->listed),
                ]),
                $path === '/api/insurances/compulsory/policies/'.self::OFFICIAL_ID.'/reprint' => Http::response([
                    'success' => true,
                    'policyId' => self::OFFICIAL_ID,
                    'transactionCode' => self::OFFICIAL_NO,
                    'pdfUrl' => 'https://in.eidc.gov.ly/pdfs/policies/'.self::OFFICIAL_NO.'/again.pdf',
                ]),
                $path === '/api/insurances/compulsory/cancel' => Http::response(['success' => true, 'message' => 'تم إلغاء الوثيقة بنجاح.', 'failureCode' => 0]),
                $path === '/api/insurances/compulsory/serial-codes/stats' => $answer($this->statsAnswer, fn () => Http::response($this->stats())),
                str_starts_with($path, '/pdfs/') => Http::response('%PDF-1.7 official', 200, ['Content-Type' => 'application/pdf']),
                default => Http::response('Not found', 404),
            };
        });
    }

    private function callCount(string $call): int
    {
        return count(array_filter($this->calls, fn (string $made) => $made === $call));
    }

    /** JSON body of the last call made to this endpoint. */
    private function sentTo(string $call): array
    {
        [$method, $path] = explode(' ', $call, 2);
        $request = collect(Http::recorded())
            ->map(fn (array $pair) => $pair[0])
            ->last(fn (Request $request) => $request->method() === $method && parse_url($request->url(), PHP_URL_PATH) === $path);

        $this->assertNotNull($request, "no call to {$call}");

        return $request->data();
    }
}
