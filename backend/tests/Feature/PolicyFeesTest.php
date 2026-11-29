<?php

namespace Tests\Feature;

use App\Models\CoverageType;
use App\Models\Policy;
use App\Models\Vehicle;
use App\Services\Pricing\PolicyFees;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyFeesTest extends TestCase
{
    use RefreshDatabase;

    private const FEES = [
        ['key' => 'tax', 'type' => 'fixed', 'value' => 0.50],
        ['key' => 'supervision', 'type' => 'percent', 'value' => 0.5],
        ['key' => 'stamp', 'type' => 'fixed', 'value' => 0.25],
        ['key' => 'issuance', 'type' => 'fixed', 'value' => 10.00],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-06-01 10:00:00'));
        $this->seedPricing();
        config(['insurance.policy.fees' => self::FEES]);
    }

    public function test_the_regulators_example_adds_up(): void
    {
        // The company's own policy: net 13.18 → 0.50 + 0.07 + 0.25 + 10.00 → 24.00.
        $fees = app(PolicyFees::class)->for('13.18');

        $this->assertSame(
            [['key' => 'tax', 'amount' => '0.50'], ['key' => 'supervision', 'amount' => '0.07'], ['key' => 'stamp', 'amount' => '0.25'], ['key' => 'issuance', 'amount' => '10.00']],
            $fees,
        );
        $this->assertSame('24.00', PolicyFees::total('13.18', $fees));
    }

    public function test_quotes_show_the_net_premium_the_fees_and_the_total(): void
    {
        $customer = $this->customer();
        // age 6 → 1.1, 1600cc → 1.1: comprehensive 6500 × 1.21 = 7865.00 net
        $vehicle = Vehicle::factory()->for($customer)->create(['year' => 2020, 'engine_cc' => 1600]);
        $coverage = CoverageType::query()->where('code', CoverageType::COMPREHENSIVE)->firstOrFail();

        $this->actingAsUser($customer)
            ->postJson('/api/v1/quotes', ['vehicle_id' => $vehicle->id, 'coverage_type_id' => $coverage->id])
            ->assertOk()
            ->assertJsonPath('data.net_premium', '7865.00')
            ->assertJsonPath('data.fees.1', ['key' => 'supervision', 'label' => 'رسوم الإشراف', 'amount' => '39.33'])
            ->assertJsonPath('data.fees.3.label', 'رسوم الإصدار')
            ->assertJsonPath('data.premium', '7915.08'); // 7865 + 0.50 + 39.33 + 0.25 + 10.00
    }

    public function test_the_policy_charges_the_total_and_keeps_the_breakdown(): void
    {
        $customer = $this->customer();
        $vehicle = Vehicle::factory()->for($customer)->create(['year' => 2020, 'engine_cc' => 1600]);
        $coverage = CoverageType::query()->where('code', CoverageType::COMPREHENSIVE)->firstOrFail();

        $id = $this->actingAsUser($customer)
            ->postJson('/api/v1/policies', ['vehicle_id' => $vehicle->id, 'coverage_type_id' => $coverage->id])
            ->assertCreated()
            ->assertJsonPath('data.premium', '7915.08')
            ->json('data.id');

        $snapshot = Policy::query()->findOrFail($id)->pricing_snapshot;
        $this->assertSame('7865.00', $snapshot['net_premium']);
        $this->assertSame('10.00', $snapshot['fees'][3]['amount']);
        $this->assertSame('7915.08', $snapshot['premium']);
    }
}
