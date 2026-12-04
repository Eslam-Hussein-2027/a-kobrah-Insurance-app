<?php

namespace Tests\Feature;

use App\Enums\EuroAssistStatus;
use App\Enums\InsuranceProduct;
use App\Enums\PersonRelationship;
use App\Jobs\PublishEuroAssistPolicy;
use App\Models\InsuredPerson;
use App\Models\Policy;
use App\Models\User;
use App\Services\Travel\EuroAssist\EuroAssistClient;
use Carbon\CarbonImmutable;
use Database\Seeders\TravelRateSeeder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Travel policies through Euro Assist's travel policy system (fake API below). Our tariff
 * (TravelRateSeeder) still lists the trips: schengen 15 days = 85.00 per traveller.
 */
class EuroAssistTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private InsuredPerson $ahmed;

    /** @var list<string> "METHOD /path" of every call to Euro Assist */
    private array $calls = [];

    /** @var list<array<string, mixed>> bodies sent to Create Policy */
    private array $created = [];

    /** Next answers (null = the normal one). */
    private mixed $createAnswer = null;

    private mixed $publishAnswer = null;

    /** @var array<string, string> host => "iis" (an ASP.NET 404 page) or "down" (no answer) */
    private array $hosts = [];

    /** The next connections to Euro Assist that time out before opening (as seen from Libya). */
    private int $dropped = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['products.offered' => array_column(InsuranceProduct::cases(), 'value')]);
        $this->travelTo(CarbonImmutable::parse('2026-11-24 10:00:00'));
        $this->seed(TravelRateSeeder::class);
        Storage::fake('local');
        Sleep::fake();

        config([
            // Publishing needs real payments (office payments are used below).
            'payments.default' => 'dpay',
            'payments.gateways.dpay.sandbox' => false,
            'insurance.euroassist.mode' => 'live',
            'insurance.euroassist.base_url' => 'https://travelpolicy-api.euro-assist.com',
            'insurance.euroassist.username' => 'alarabia',
            'insurance.euroassist.password' => 'secret-password',
            // The account's only plan (as the test account Euro Assist gave the company).
            'insurance.euroassist.plan' => 1018,
        ]);

        $this->customer = $this->customer();
        $this->ahmed = InsuredPerson::factory()->for($this->customer)->create([
            'full_name' => 'Ahmed Ali Salem',
            'surname' => 'Alsherif',
            'gender' => 'male',
            'nationality' => 'LY',
            'birth_date' => '1988-04-12',
            'passport_no' => 'LY1234567',
        ]);

        $this->fakeEuroAssist();
    }

    // ------------------------------------------------------------------ Price

    public function test_without_the_link_the_price_is_our_table(): void
    {
        config(['insurance.euroassist.mode' => 'off']);

        $this->price()
            ->assertOk()
            ->assertJsonPath('data.source', 'tariff')
            ->assertJsonPath('data.price_per_traveller', '85.00')
            ->assertJsonPath('data.premium', '85.00');

        $this->assertSame([], $this->calls);
    }

    public function test_the_price_is_euro_assists_draft_premium(): void
    {
        $this->price()
            ->assertOk()
            ->assertJsonPath('data.source', 'euroassist')
            ->assertJsonPath('data.price_per_traveller', null)
            ->assertJsonPath('data.travellers', 1)
            ->assertJsonPath('data.premium', '47.50');

        $this->assertSame(['POST /api/Login/Login', 'GET /Policy/getPloiciesLookUps', 'POST /Policy/Create%20Policy'], $this->calls);
        $this->assertSame([
            'policyType' => 1,
            'firstName' => 'AHMED ALI SALEM',
            'lastName' => 'ALSHERIF',
            'dateOfBirth' => '1988-04-12T00:00:00.000Z',
            'passportNo' => 'LY1234567',
            // Their own number for Libya, from their country list.
            'nationality' => 124,
            'gender' => 1,
            'fromDate' => '2026-12-01T00:00:00.000Z',
            'toDate' => '2026-12-15T00:00:00.000Z',
            'duration' => 15,
            'polcyZone' => '1',
            'policyPlan' => '1018',
            'destination' => null,
        ], $this->created[0]);

        // Asking again for the same trip reuses the draft (and the login and their lists).
        $this->price()->assertOk()->assertJsonPath('data.premium', '47.50');
        $this->assertCount(3, $this->calls);
    }

    public function test_issuing_takes_over_the_priced_draft(): void
    {
        $this->price()->assertOk();

        $this->buy()
            ->assertCreated()
            ->assertJsonPath('data.premium', '47.50')
            ->assertJsonPath('data.status.value', 'PENDING_PAYMENT')
            ->assertJsonPath('data.policy_no', fn (string $number) => str_starts_with($number, 'POL-'));

        $policy = Policy::query()->sole();
        $this->assertSame('EA-DRAFT-1', $policy->euroassist_policy_id);
        $this->assertSame(EuroAssistStatus::Draft, $policy->euroassist_status);
        $this->assertSame('euroassist', $policy->pricing_snapshot['source']);
        $this->assertSame('Ahmed Ali Salem', $policy->travellers->sole()->first_name);
        $this->assertCount(1, $this->created);

        // A second policy for the same trip gets its own draft: one draft is never paid twice.
        $this->buy()->assertCreated();
        $this->assertCount(2, $this->created);
        $this->assertSame('EA-DRAFT-2', Policy::query()->latest('id')->value('euroassist_policy_id'));
    }

    public function test_a_family_goes_as_a_family_policy_with_their_relationships(): void
    {
        $mona = $this->person('Mona Khaled', 'female', PersonRelationship::Spouse, ['nationality' => 'TN', 'birth_date' => '1990-03-22', 'passport_no' => 'TN7654321']);
        $sara = $this->person('Sara Ahmed', 'female', PersonRelationship::Child, ['birth_date' => '2015-06-01']);
        $omar = $this->person('Omar Ahmed', 'male', PersonRelationship::Child, ['birth_date' => '2018-09-10']);

        $this->price(['person_ids' => [$this->ahmed->id, $mona->id, $sara->id, $omar->id]])->assertOk()->assertJsonPath('data.travellers', 4);

        $this->assertSame(3, $this->created[0]['policyType']);
        $this->assertSame([
            'firstName' => 'MONA KHALED',
            'lastName' => 'ALSHERIF',
            'dateOfBirth' => '1990-03-22T00:00:00.000Z',
            'passportNo' => 'TN7654321',
            'nationality' => 218,
            'gender' => 2,
            'relationship' => 3,
        ], $this->created[0]['members'][0]);
        // Spouse 3, daughter 2, son 1: their list, not the guide's.
        $this->assertSame([3, 2, 1], array_column($this->created[0]['members'], 'relationship'));
    }

    public function test_travellers_who_are_not_spouse_or_children_go_as_a_group(): void
    {
        $father = $this->person('Ali Salem', 'male', PersonRelationship::Parent, ['birth_date' => '1958-01-15']);
        $mona = $this->person('Mona Khaled', 'female', PersonRelationship::Spouse);

        $this->price(['person_ids' => [$this->ahmed->id, $mona->id, $father->id]])->assertOk();

        // They have no "parent": a group policy, the spouse still named as such.
        $this->assertSame(2, $this->created[0]['policyType']);
        $this->assertSame([3, null], array_column($this->created[0]['members'], 'relationship'));
    }

    public function test_a_nationality_they_do_not_list_cannot_be_bought_online(): void
    {
        $this->ahmed->update(['nationality' => 'XK']);

        $this->price()
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن إصدار تأمين السفر من التطبيق لجنسية Ahmed Ali Salem Alsherif. يرجى التواصل مع الفرع.');

        $this->assertNotContains('POST /Policy/Create%20Policy', $this->calls);
    }

    // ------------------------------------------------------------------ Price calculator (by date of birth)

    public function test_the_calculator_asks_for_dates_of_birth_only_when_euro_assist_prices(): void
    {
        $this->actingAsUser($this->customer)->getJson('/api/v1/travel/options')->assertJsonPath('data.price_by_age', true);

        config(['insurance.euroassist.mode' => 'off']);
        $this->getJson('/api/v1/travel/options')->assertJsonPath('data.price_by_age', false);

        // Our table: the same price for every age.
        $this->estimate(['2001-06-01', '1986-03-10'])
            ->assertOk()
            ->assertJsonPath('data.source', 'tariff')
            ->assertJsonPath('data.travellers', [['age' => 25, 'premium' => '85.00'], ['age' => 40, 'premium' => '85.00']])
            ->assertJsonPath('data.premium', '170.00');
        $this->assertSame([], $this->calls);
    }

    public function test_the_calculator_shows_euro_assists_price_for_each_age(): void
    {
        // Their price list: 10 under 30, 15 from 30.
        $this->createAnswer = fn (Request $request) => Http::response([
            'policyId' => 7000 + count($this->calls),
            'total' => str_starts_with($request->data()['dateOfBirth'], '2001') ? 10 : 15,
        ]);

        $this->estimate(['2001-06-01', '1986-03-10'])
            ->assertOk()
            ->assertJsonPath('data.source', 'euroassist')
            ->assertJsonPath('data.travellers', [['age' => 25, 'premium' => '10.00'], ['age' => 40, 'premium' => '15.00']])
            ->assertJsonPath('data.premium', '25.00');

        // A stand-in traveller of that age, on a single policy from tomorrow; never published.
        $sent = array_values(array_filter($this->calls, fn (string $call) => $call === 'POST /Policy/Create%20Policy'));
        $this->assertCount(2, $sent);
        $this->assertSame(0, $this->callCount('PUT /Policy/Publish%20Policy/7003/true'));

        // Same ages, other customers and dates of birth: their price is reused, no new draft.
        $this->actingAsUser($this->customer())->postJson('/api/v1/travel/estimate', [
            'zone' => 'schengen', 'days' => 15, 'birth_dates' => ['2001-01-20', '1986-11-01', '2001-03-03'],
        ])->assertOk()->assertJsonPath('data.premium', '35.00');
        $this->assertSame(2, $this->callCount('POST /Policy/Create%20Policy'));
    }

    public function test_the_calculator_sends_a_stand_in_traveller(): void
    {
        $this->estimate(['2001-06-01'])->assertOk()->assertJsonPath('data.premium', '47.50');

        $this->assertSame([
            'policyType' => 1,
            'firstName' => 'PRICE',
            'lastName' => 'ESTIMATE',
            'dateOfBirth' => '2001-06-01T00:00:00.000Z',
            'passportNo' => 'X0000000',
            'nationality' => 124,
            'gender' => 1,
            'fromDate' => '2026-11-25T00:00:00.000Z',
            'toDate' => '2026-12-09T00:00:00.000Z',
            'duration' => 15,
            'polcyZone' => '1',
            'policyPlan' => '1018',
            'destination' => null,
        ], $this->created[0]);
    }

    public function test_the_calculator_says_when_their_price_list_has_no_price(): void
    {
        $this->createAnswer = $this->noPrice();

        $this->estimate(['2001-06-01'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يوجد سعر لهذه الرحلة في منظومة تأمين السفر (حسب المنطقة أو مدة الرحلة أو عمر المسافر). يرجى التواصل مع الفرع.');

        $errors = $this->estimate(['2030-01-01'])->assertUnprocessable()->json('errors');
        $this->assertStringContainsString('تاريخ الميلاد', $errors['birth_dates.0'][0]);
    }

    public function test_names_must_be_in_english_letters(): void
    {
        $this->ahmed->update(['full_name' => 'أحمد علي سالم', 'surname' => 'الشريف']);

        $this->price()
            ->assertUnprocessable()
            ->assertJsonPath('message', 'اكتب الاسم واللقب بالأحرف الإنجليزية كما في جواز السفر لـ: أحمد علي سالم الشريف');
        $this->assertSame([], $this->calls);

        // The person form asks for them that way, and says so.
        $this->getJson('/api/v1/persons/options')->assertOk()->assertJsonPath('data.latin_names', true);
        $this->putJson('/api/v1/persons/'.$this->ahmed->id, [
            'full_name' => 'أحمد علي سالم', 'surname' => 'Alsherif', 'gender' => 'male', 'nationality' => 'LY',
            'birth_date' => '1988-04-12', 'birth_place' => 'بنغازي', 'passport_no' => 'LY1234567',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.full_name.0', 'اكتب الاسم بالأحرف الإنجليزية كما في جواز السفر.')
            ->assertJsonMissingPath('errors.surname');

        config(['insurance.euroassist.mode' => 'off']);
        $this->getJson('/api/v1/persons/options')->assertJsonPath('data.latin_names', false);
    }

    public function test_a_refusal_is_shown_with_euro_assists_reason(): void
    {
        $this->createAnswer = Http::response(['message' => 'Passport number already insured for these dates'], 400);

        $this->price()
            ->assertUnprocessable()
            ->assertJsonPath('message', 'رفضت منظومة تأمين السفر البيانات: Passport number already insured for these dates');
    }

    public function test_a_trip_their_price_list_does_not_cover_sends_the_customer_to_the_branch(): void
    {
        $this->createAnswer = $this->noPrice();

        $this->price()
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يوجد سعر لهذه الرحلة في منظومة تأمين السفر (حسب المنطقة أو مدة الرحلة أو عمر المسافر). يرجى التواصل مع الفرع.');
    }

    public function test_when_euro_assist_is_down_the_customer_is_asked_to_try_later(): void
    {
        $this->createAnswer = Http::response('<html>Bad gateway</html>', 502);

        $this->price()
            ->assertStatus(503)
            ->assertJsonPath('message', 'تعذّر الاتصال بمنظومة تأمين السفر الآن. حاول مرة أخرى بعد قليل.');
    }

    public function test_a_connection_that_does_not_open_is_tried_again(): void
    {
        // Login, their lists and the draft each lose their first two connections.
        $this->dropped = 2;
        $this->price()->assertOk();
        $this->assertSame(['POST /api/Login/Login', 'GET /Policy/getPloiciesLookUps', 'POST /Policy/Create%20Policy'], $this->calls);

        // Three tries in all: then the customer is asked to try later.
        $this->dropped = 3;
        $this->price(['days' => 30])->assertStatus(503);
        $this->assertSame(1, $this->callCount('POST /Policy/Create%20Policy'));

        // Waiting for an answer that never came is not retried: the request may have reached them.
        $this->createAnswer = fn () => throw new ConnectionException('cURL error 28: Operation timed out after 30001 milliseconds with 0 bytes received');
        $this->price(['start_date' => '2026-12-02'])->assertStatus(503);
        $this->assertSame(2, $this->callCount('POST /Policy/Create%20Policy'));
    }

    public function test_check_command_explains_a_connection_that_drops_after_the_login(): void
    {
        $this->artisan('euroassist:check')->assertSuccessful();
        $this->dropped = 0;

        // As seen from the office: the login works, the next request does not get through.
        Http::fake(fn (Request $request) => str_ends_with($request->url(), '/api/Login/Login')
            ? Http::response(['token' => 'jwt-1', 'expiresOn' => now()->addHour()->toIso8601ZuluString()])
            : throw new ConnectionException('cURL error 28: Connection timed out after 8003 milliseconds'));

        $this->artisan('euroassist:check')
            ->expectsOutputToContain('Login: accepted')
            ->expectsOutputToContain('travelpolicy-api.euro-assist.com accepted the login, then did not answer (each request was tried 3 times)')
            ->expectsOutputToContain('Test-NetConnection travelpolicy-api.euro-assist.com -Port 443')
            ->assertFailed();
    }

    public function test_an_expired_token_is_renewed_once(): void
    {
        $this->price()->assertOk();
        $this->createAnswer = fn () => $this->callCount('POST /api/Login/Login') === 1
            ? Http::response(['message' => 'token expired'], 401)
            : null;

        $this->price(['days' => 30])->assertOk();

        $this->assertSame(2, $this->callCount('POST /api/Login/Login'));
    }

    // ------------------------------------------------------------------ Publishing after payment

    public function test_a_paid_policy_is_published_with_euro_assists_number_and_certificate(): void
    {
        $policyId = $this->buy()->json('data.id');

        $this->payAtOffice($policyId)->assertOk();

        // Published right after the payment was recorded.
        $this->adminPolicy($policyId)
            ->assertJsonPath('data.status.value', 'ACTIVE')
            ->assertJsonPath('data.euroassist.status.value', 'published')
            ->assertJsonPath('data.euroassist.policy_no', 'EA-2026-000123');

        $this->assertContains('PUT /Policy/Publish%20Policy/EA-DRAFT-1/true', $this->calls);
        $this->assertContains('GET /Policy/pdf/generate/EA-DRAFT-1', $this->calls);

        $this->actingAsUser($this->customer)->getJson("/api/v1/policies/{$policyId}")
            ->assertJsonPath('data.policy_no', 'EA-2026-000123')
            ->assertJsonPath('data.official', true);

        $response = $this->get("/api/v1/policies/{$policyId}/pdf")->assertOk();
        $this->assertSame('%PDF-1.4 Euro Assist certificate', $response->streamedContent());
    }

    public function test_with_test_payments_nothing_is_published(): void
    {
        config(['payments.default' => 'simulator']);
        $policyId = $this->buy()->json('data.id');

        $this->payAtOffice($policyId)->assertOk()->assertJsonPath('data.status.value', 'ACTIVE');

        $this->assertSame(0, $this->callCount('PUT /Policy/Publish%20Policy/EA-DRAFT-1/true'));
        $this->assertSame(EuroAssistStatus::Draft, Policy::query()->sole()->euroassist_status);
    }

    public function test_no_answer_is_retried_by_the_queue_and_the_scheduler(): void
    {
        Queue::fake();
        $policyId = $this->buy()->json('data.id');
        $this->publishAnswer = Http::response('Service Unavailable', 503);

        $this->payAtOffice($policyId)->assertOk();
        $this->adminPolicy($policyId)
            ->assertJsonPath('data.status.value', 'ISSUING')
            ->assertJsonPath('data.euroassist.status.value', 'pending');
        Queue::assertPushed(PublishEuroAssistPolicy::class);

        $this->actingAsUser($this->customer)->getJson("/api/v1/policies/{$policyId}")
            ->assertJsonPath('data.issuing_message', 'تم الدفع، والوثيقة قيد الإصدار من منظومة تأمين السفر. ستصبح سارية خلال دقائق.');

        $this->publishAnswer = null;
        $this->travelTo(now()->addMinutes(5));
        $this->artisan('euroassist:publish-pending')->assertSuccessful();

        $policy = Policy::query()->sole();
        $this->assertTrue($policy->isActive());
        $this->assertSame(EuroAssistStatus::Published, $policy->euroassist_status);
        $this->assertSame(2, $policy->euroassist_attempts);
    }

    public function test_a_refusal_waits_for_an_admin_to_retry_or_refund(): void
    {
        $policyId = $this->buy()->json('data.id');
        $this->publishAnswer = Http::response(['success' => false, 'message' => 'Plan not allowed for this zone'], 200);

        $this->payAtOffice($policyId)->assertOk();
        $this->adminPolicy($policyId)
            ->assertJsonPath('data.status.value', 'ISSUING')
            ->assertJsonPath('data.euroassist.status.value', 'failed')
            ->assertJsonPath('data.euroassist.error', 'Plan not allowed for this zone')
            ->assertJsonPath('data.euroassist.can_retry', true);

        // The scheduler leaves refusals alone.
        $this->travelTo(now()->addMinutes(5));
        $this->artisan('euroassist:publish-pending')->assertSuccessful();
        $this->assertSame(1, $this->callCount('PUT /Policy/Publish%20Policy/EA-DRAFT-1/true'));

        $this->publishAnswer = null;
        $this->actingAsUser($this->admin())
            ->postJson("/api/v1/admin/policies/{$policyId}/euroassist/retry")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'ACTIVE');
    }

    public function test_admin_refunds_a_policy_euro_assist_refused(): void
    {
        $policyId = $this->buy()->json('data.id');
        $this->publishAnswer = Http::response(['message' => 'Traveller too old for this plan'], 422);
        $this->payAtOffice($policyId)->assertOk();
        $this->adminPolicy($policyId)->assertJsonPath('data.euroassist.status.value', 'failed');

        $this->actingAsUser($this->admin())
            ->postJson("/api/v1/admin/policies/{$policyId}/euroassist/refund")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'CANCELLED')
            ->assertJsonPath('data.payments.0.requires_refund', true);
    }

    public function test_paid_after_the_trip_started_gets_a_new_draft_from_today(): void
    {
        $policyId = $this->buy(['start_date' => '2026-11-25'])->json('data.id');
        $this->travelTo(CarbonImmutable::parse('2026-11-27 09:00:00'));

        $this->payAtOffice($policyId)->assertOk();
        $this->adminPolicy($policyId)
            ->assertJsonPath('data.status.value', 'ACTIVE')
            ->assertJsonPath('data.start_date', '2026-11-27')
            ->assertJsonPath('data.end_date', '2026-12-11');

        $this->assertCount(2, $this->created);
        $this->assertSame('2026-11-27T00:00:00.000Z', $this->created[1]['fromDate']);
        // From the copy kept on the policy.
        $this->assertSame(['AHMED ALI SALEM', 'ALSHERIF'], [$this->created[1]['firstName'], $this->created[1]['lastName']]);
        $this->assertContains('PUT /Policy/Publish%20Policy/EA-DRAFT-2/true', $this->calls);
    }

    // ------------------------------------------------------------------ Check command

    public function test_check_command_shows_the_account_plans_and_zones(): void
    {
        $this->artisan('euroassist:check')
            ->expectsOutputToContain('Login: accepted')
            ->expectsOutputToContain('Plans: 1018 Demo')
            ->expectsOutputToContain('Policy types: 1 Single Policy, 2 Group Policy, 3 Family Policy')
            ->expectsOutputToContain('Plan used: 1018 (Demo)')
            ->expectsOutputToContain('Zone schengen → 1 (Europe)')
            ->expectsOutputToContain('Zone worldwide → 3 (Worldwide)')
            ->expectsOutputToContain('Members: spouse → 3 (Spouse), son → 1 (Son), daughter → 2 (Daughter), father → none, mother → none')
            ->expectsOutputToContain('Nationalities: 5 of our 196 found in their list (LY → 124 Libya)')
            ->expectsOutputToContain('Not found (these customers cannot buy online): DZ Algeria')
            ->expectsOutputToContain('All good.')
            ->assertSuccessful();

        $this->assertNotContains('POST /Policy/Create%20Policy', $this->calls);
    }

    public function test_check_command_says_which_plan_to_set(): void
    {
        config(['insurance.euroassist.plan' => 8]);

        $this->artisan('euroassist:check --raw')
            ->expectsOutputToContain("EUROASSIST_PLAN=8 is not one of the account's plans: set EUROASSIST_PLAN=1018 in .env.")
            ->expectsOutputToContain('Libya in their countries: [{"id":124,"code":"LY","name":"Libya"}]')
            ->expectsOutputToContain('Done, with 1 warning(s) above')
            ->assertSuccessful();
    }

    public function test_check_command_creates_one_test_draft_on_request(): void
    {
        $this->artisan('euroassist:check --quote')
            ->expectsConfirmation('Create ONE draft policy at Euro Assist for a test traveller? It is not published and nothing is owed.', 'yes')
            ->expectsOutputToContain('Draft: id EA-DRAFT-1, number —, premium 47.500')
            ->assertSuccessful();

        $this->assertSame('TEST', $this->created[0]['firstName']);
        $this->assertSame(124, $this->created[0]['nationality']);
        $this->assertSame(0, $this->callCount('PUT /Policy/Publish%20Policy/EA-DRAFT-1/true'));
    }

    public function test_check_command_looks_for_a_trip_their_price_list_covers(): void
    {
        // As the Demo plan answered: no price for Europe, 7 days, age 36. Here only 30 days to the Arab zone is priced.
        $this->createAnswer = fn (Request $request) => $request->data()['duration'] === 30 && $request->data()['polcyZone'] === '2'
            ? null
            : $this->noPrice();

        $this->artisan('euroassist:check --quote')
            ->expectsConfirmation('Create ONE draft policy at Euro Assist for a test traveller? It is not published and nothing is owed.', 'yes')
            ->expectsOutputToContain('Draft refused: rejected — Price Not Found please check price list for zone and plan and age ..')
            ->expectsOutputToContain('Trying other zones, trip lengths and ages')
            ->expectsOutputToContain('zone schengen (1) · 7 days: no price for ages 25, 45, 65')
            ->expectsOutputToContain('zone schengen (1) · 92 days: no price for ages 25, 45, 65')
            ->expectsOutputToContain('zone arab (2) · 7 days: no price for ages 25, 45, 65')
            ->expectsOutputToContain('Priced: zone arab (2) · 30 days · age 25')
            ->expectsOutputToContain('Draft: id EA-DRAFT-1, number —, premium 47.500')
            ->assertSuccessful();

        $this->assertCount(1, $this->created);
    }

    public function test_check_command_says_when_the_plan_has_no_prices(): void
    {
        $this->createAnswer = $this->noPrice();

        $this->artisan('euroassist:check --quote')
            ->expectsConfirmation('Create ONE draft policy at Euro Assist for a test traveller? It is not published and nothing is owed.', 'yes')
            ->expectsOutputToContain('zone worldwide (3) · 92 days: no price for ages 25, 45, 65')
            ->expectsOutputToContain('No price for any of these trips: plan 1018 has no price list at Euro Assist yet.')
            ->assertFailed();

        $this->assertSame([], $this->created);
        $this->assertSame(1 + 3 * 4 * 3, $this->callCount('POST /Policy/Create%20Policy'));
    }

    public function test_check_command_finds_the_api_host(): void
    {
        config(['insurance.euroassist.base_url' => 'https://portal.example.ly']);
        $this->app->forgetInstance(EuroAssistClient::class);

        $this->artisan('euroassist:check')
            ->expectsOutputToContain('Set this in .env: EUROASSIST_BASE_URL=https://travelpolicy-api.euro-assist.com')
            ->assertSuccessful();
    }

    public function test_check_command_explains_a_refused_login_without_showing_it(): void
    {
        config(['insurance.euroassist.password' => 'wrong-password ']);

        $this->artisan('euroassist:check')
            ->expectsOutputToContain('login: unauthorized — Euro Assist API 401 (unauthorized): Username or Password is incorrect')
            ->expectsOutputToContain('EUROASSIST_USERNAME: 8 characters')
            ->expectsOutputToContain('EUROASSIST_PASSWORD: 15 characters')
            ->expectsOutputToContain('EUROASSIST_PASSWORD starts or ends with a space: remove it.')
            ->doesntExpectOutputToContain('wrong-password')
            ->expectsOutputToContain('Try the same username and password on the Swagger page')
            ->assertFailed();

        // One try: another address would not help.
        $this->assertSame(['POST /api/Login/Login'], $this->calls);
    }

    public function test_check_command_explains_an_address_that_does_not_answer(): void
    {
        // As seen from the office: the portal has no API, the API host does not answer.
        $this->hosts = ['travelpolicy.euro-assist.com' => 'iis', 'travelpolicy-api.euro-assist.com' => 'down'];

        $this->artisan('euroassist:check')
            ->expectsOutputToContain('login: not_found — Euro Assist API 404 (not_found): The resource cannot be found.')
            ->doesntExpectOutputToContain('font-family')
            ->expectsOutputToContain('Login failed. Check the address with Euro Assist (EUROASSIST_BASE_URL).')
            ->expectsOutputToContain('travelpolicy-api.euro-assist.com did not answer at all: it may only accept known IP addresses.')
            ->assertFailed();
    }

    // ------------------------------------------------------------------ Helpers

    private function price(array $overrides = []): TestResponse
    {
        return $this->actingAsUser($this->customer)->postJson('/api/v1/travel/price', $this->trip($overrides));
    }

    /** @param  list<string>  $birthDates */
    private function estimate(array $birthDates, string $zone = 'schengen', int $days = 15): TestResponse
    {
        return $this->actingAsUser($this->customer)->postJson('/api/v1/travel/estimate', [
            'zone' => $zone, 'days' => $days, 'birth_dates' => $birthDates,
        ]);
    }

    private function buy(array $overrides = []): TestResponse
    {
        return $this->actingAsUser($this->customer)->postJson('/api/v1/policies/travel', $this->trip($overrides));
    }

    /** @return array<string, mixed> */
    private function trip(array $overrides): array
    {
        return array_merge([
            'zone' => 'schengen',
            'days' => 15,
            'start_date' => '2026-12-01',
            'person_ids' => [$this->ahmed->id],
        ], $overrides);
    }

    private function payAtOffice(int $policyId): TestResponse
    {
        return $this->actingAsUser($this->admin())
            ->postJson("/api/v1/admin/policies/{$policyId}/confirm-office-payment", ['reference' => 'RCPT-1']);
    }

    private function adminPolicy(int $policyId): TestResponse
    {
        return $this->actingAsUser($this->admin())->getJson("/api/v1/admin/policies/{$policyId}")->assertOk();
    }

    /** A saved person of the customer: Ahmed's family unless the details say otherwise. */
    private function person(string $name, string $gender, PersonRelationship $relationship, array $details = []): InsuredPerson
    {
        return InsuredPerson::factory()->for($this->customer)->create([
            'full_name' => $name,
            'surname' => 'Alsherif',
            'gender' => $gender,
            'nationality' => 'LY',
            'birth_date' => '1985-01-01',
            'passport_no' => 'LY'.random_int(1000000, 9999999),
            'relationship' => $relationship,
            ...$details,
        ]);
    }

    /** Their answer when the plan's price list has nothing for the zone, trip length or age. */
    private function noPrice(): Response|PromiseInterface
    {
        return Http::response('Price Not Found please check price list for zone and plan and age ..', 400, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    private function callCount(string $call): int
    {
        return count(array_filter($this->calls, fn (string $made) => $made === $call));
    }

    /**
     * travelpolicy.euro-assist.com and travelpolicy-api.euro-assist.com answer; any other host is a
     * web portal (an HTML page).
     */
    private function fakeEuroAssist(): void
    {
        Http::fake(function (Request $request) {
            $host = (string) parse_url($request->url(), PHP_URL_HOST);
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            $call = $request->method().' '.$path;

            if (($this->hosts[$host] ?? null) === 'down' || ($this->dropped > 0 && $this->dropped-- > 0)) {
                throw new ConnectionException('cURL error 28: Connection timed out after 10000 milliseconds');
            }

            if (($this->hosts[$host] ?? null) === 'iis') {
                return Http::response(
                    '<html><head><title>The resource cannot be found.</title><style>body {font-family:"Verdana"}</style></head>'
                    .'<body><h1>Server Error in \'/\' Application.</h1><h2><i>The resource cannot be found.</i></h2></body></html>',
                    404,
                    ['Content-Type' => 'text/html'],
                );
            }

            if (! str_contains($host, 'euro-assist.com')) {
                return Http::response('<!doctype html><title>Portal</title>', 200, ['Content-Type' => 'text/html']);
            }

            $this->calls[] = $call;
            $answer = fn (mixed $given) => $given instanceof \Closure ? $given($request) : $given;

            if ($path !== '/api/Login/Login') {
                $this->assertSame(['Bearer jwt-'.$this->callCount('POST /api/Login/Login')], $request->header('Authorization'));
            } else {
                if ($request->data() !== ['username' => 'alarabia', 'password' => 'secret-password']) {
                    return Http::response('Username or Password is incorrect', 401);
                }
            }

            return match (true) {
                $path === '/api/Login/Login' => Http::response([
                    'token' => 'jwt-'.$this->callCount('POST /api/Login/Login'),
                    'message' => 'Authenticated !.. , Welcome to Our Api',
                    'expiresOn' => now()->addHours(2)->toIso8601ZuluString(),
                ]),
                // As the company's test account answers: their own country numbers (with the ISO code), Son / Daughter / Spouse.
                $path === '/Policy/getPloiciesLookUps' => Http::response([
                    'ploicyTypes' => [['id' => 1, 'type' => 'Single Policy'], ['id' => 2, 'type' => 'Group Policy'], ['id' => 3, 'type' => 'Family Policy']],
                    'plans' => [['id' => 1018, 'name' => 'Demo']],
                    'zones' => [['id' => 1, 'name' => 'Europe'], ['id' => 2, 'name' => 'Worldwide excluding USA and Canada'], ['id' => 3, 'name' => 'Worldwide']],
                    'countries' => [
                        ['id' => 66, 'code' => 'EG', 'name' => 'Egypt'], ['id' => 124, 'code' => 'LY', 'name' => 'Libya'],
                        ['id' => 199, 'code' => 'ES', 'name' => 'Spain'], ['id' => 218, 'code' => 'TN', 'name' => 'Tunisia'],
                        ['id' => 230, 'code' => 'GB', 'name' => 'United Kingdom'], ['id' => 240, 'code' => 'AW', 'name' => 'Aruba'],
                    ],
                    'relationships' => [['id' => 1, 'name' => 'Son'], ['id' => 2, 'name' => 'Daughter'], ['id' => 3, 'name' => 'Spouse']],
                ]),
                $path === '/Policy/Create%20Policy' => $answer($this->createAnswer) ?? (function () use ($request) {
                    $this->created[] = $request->data();

                    return Http::response([
                        'policyId' => 'EA-DRAFT-'.count($this->created),
                        'premium' => 47.5,
                        'total' => 47.5,
                    ]);
                })(),
                str_starts_with($path, '/Policy/Publish%20Policy/') => $answer($this->publishAnswer)
                    ?? Http::response(['success' => true, 'policyNo' => 'EA-2026-000123']),
                str_starts_with($path, '/Policy/pdf/generate/') => Http::response('%PDF-1.4 Euro Assist certificate', 200, ['Content-Type' => 'application/pdf']),
                default => Http::response(['message' => 'Not found'], 404),
            };
        });
    }
}
