<?php

namespace Tests\Feature;

use App\Enums\PolicyStatus;
use App\Models\CoverageType;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Policy\PolicyPdfService;
use App\Services\Policy\PolicyService;
use App\Services\Policy\PolicyVerificationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Company rule: cover begins two hours after issuance at the earliest, for every product, and never
 * before the policy period starts (motor: noon of the start date; travel: the start of the day).
 */
class CoverStartTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->travelTo(CarbonImmutable::parse('2026-06-01 10:00:00'));
        $this->seedPricing();

        $this->customer = $this->customer();
        $this->vehicle = Vehicle::factory()->for($this->customer)->create(['plate_no' => '5-123456']);
    }

    private function motorPolicy(string $start): Policy
    {
        return Policy::factory()->for($this->vehicle)->create([
            'coverage_type_id' => CoverageType::query()->where('code', CoverageType::THIRD_PARTY)->value('id'),
            'start_date' => $start,
            'end_date' => CarbonImmutable::parse($start)->addYear(),
        ]);
    }

    private function travelPolicy(string $start): Policy
    {
        return Policy::factory()->travel()->for($this->customer)->create(['start_date' => $start]);
    }

    private function pay(Policy $policy): Policy
    {
        $this->actingAsUser($this->admin())
            ->postJson("/api/v1/admin/policies/{$policy->id}/confirm-office-payment")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'ACTIVE');

        return $policy->refresh();
    }

    private function verifyPage(Policy $policy): TestResponse
    {
        return $this->get(app(PolicyVerificationService::class)->url($policy))->assertOk();
    }

    public function test_a_travel_policy_paid_on_its_start_day_covers_from_two_hours_later(): void
    {
        $policy = $this->pay($this->travelPolicy('2026-06-01'));

        $this->assertSame('2026-06-01 10:00', $policy->issued_at->format('Y-m-d H:i'));
        $this->assertSame('2026-06-01 12:00', $policy->effective_at->format('Y-m-d H:i'));

        $this->actingAsUser($this->customer)
            ->getJson("/api/v1/policies/{$policy->id}")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'ACTIVE')
            ->assertJsonPath('data.cover_started', false)
            ->assertJsonPath('data.effective_at', $policy->effective_at->toIso8601String())
            ->assertJsonPath('data.starts_message', 'صدرت الوثيقة، وتبدأ التغطية الساعة 12:00 يوم 2026-06-01.');

        $this->travelTo(CarbonImmutable::parse('2026-06-01 11:59:00'));
        $this->verifyPage($policy)
            ->assertSee('الوثيقة صادرة ولم تبدأ تغطيتها بعد')
            ->assertSee('2026-06-01 12:00');

        $this->travelTo(CarbonImmutable::parse('2026-06-01 12:00:00'));
        $this->verifyPage($policy)->assertSee('الوثيقة سارية');
        $this->actingAsUser($this->customer)
            ->getJson("/api/v1/policies/{$policy->id}")
            ->assertJsonPath('data.cover_started', true)
            ->assertJsonPath('data.starts_message', null);
    }

    public function test_a_motor_policy_paid_ahead_of_its_start_covers_from_noon_of_the_start_date(): void
    {
        $policy = $this->pay($this->motorPolicy('2026-06-10'));

        $this->assertSame('2026-06-10 12:00', $policy->effective_at->format('Y-m-d H:i'));

        $this->actingAsUser($this->customer)
            ->getJson("/api/v1/policies/{$policy->id}")
            ->assertJsonPath('data.starts_message', 'صدرت الوثيقة، وتبدأ التغطية الساعة 12:00 يوم 2026-06-10.');

        // Typed verification: not a valid document until then.
        $this->getJson('/api/v1/policies/verify?policy_no='.$policy->policy_no.'&plate_no=5-123456')
            ->assertJsonPath('data.result.value', 'NOT_FOUND');

        $this->travelTo(CarbonImmutable::parse('2026-06-10 12:00:00'));
        $this->getJson('/api/v1/policies/verify?policy_no='.$policy->policy_no.'&plate_no=5-123456')
            ->assertJsonPath('data.result.value', 'VALID');
    }

    public function test_a_late_motor_payment_after_noon_prints_when_cover_begins(): void
    {
        $policy = $this->motorPolicy('2026-05-25');
        $this->travelTo(CarbonImmutable::parse('2026-06-01 11:30:00'));

        $policy = $this->pay($policy);

        // Moved to today (full term kept); two hours after payment is later than noon.
        $this->assertSame('2026-06-01', $policy->start_date->toDateString());
        $this->assertSame('2026-06-01 13:30', $policy->effective_at->format('Y-m-d H:i'));

        $html = app(PolicyPdfService::class)->html($policy);
        $this->assertStringContainsString('تبدأ التغطية', $html);
        $this->assertStringContainsString('01/06/2026 - 13:30', $html);
        $this->assertStringNotContainsString('من ظهر يوم', $html);
        $this->assertStringContainsString('إلى ظهر يوم', $html);
    }

    public function test_the_policy_form_keeps_from_noon_when_cover_begins_at_noon(): void
    {
        $policy = $this->pay($this->motorPolicy('2026-06-02'));

        $html = app(PolicyPdfService::class)->html($policy);
        $this->assertStringContainsString('من ظهر يوم', $html);
        $this->assertStringContainsString('02/06/2026 - 12:00', $html);
    }

    public function test_the_delay_can_be_turned_off(): void
    {
        config(['insurance.policy.activation_delay_hours' => 0]);

        $policy = $this->pay($this->travelPolicy('2026-06-01'));

        // From issuance itself: cover never begins before the policy is issued.
        $this->assertSame('2026-06-01 10:00', $policy->effective_at->format('Y-m-d H:i'));
        $this->assertTrue($policy->coverHasStarted());
    }

    public function test_policies_issued_before_the_rule_keep_covering_from_their_start_date(): void
    {
        $policy = Policy::factory()->active()->for($this->vehicle)->create(['start_date' => '2026-06-01']);

        $this->assertNull($policy->effective_at);
        $this->assertTrue($policy->coverHasStarted());
        $this->verifyPage($policy)->assertSee('الوثيقة سارية');
    }

    public function test_admin_sees_when_cover_begins(): void
    {
        $policy = $this->pay($this->travelPolicy('2026-06-01'));

        $this->actingAsUser($this->admin())
            ->getJson("/api/v1/admin/policies/{$policy->id}")
            ->assertOk()
            ->assertJsonPath('data.effective_at', $policy->effective_at->toIso8601String());
    }

    public function test_service_activation_sets_both_times(): void
    {
        $policy = $this->travelPolicy('2026-06-03');
        app(PolicyService::class)->activate($policy);

        $policy->refresh();
        $this->assertSame(PolicyStatus::Active, $policy->status);
        $this->assertSame('2026-06-01 10:00', $policy->issued_at->format('Y-m-d H:i'));
        $this->assertSame('2026-06-03 00:00', $policy->effective_at->format('Y-m-d H:i'));
    }
}
