<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\LogAdminActions;
use App\Models\Policy;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use RuntimeException;
use Tests\TestCase;

/**
 * The launch security checklist, one test per protection.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private TestHandler $securityLog;

    protected function setUp(): void
    {
        parent::setUp();

        // Capture the security log in memory.
        $this->securityLog = new TestHandler;
        config(['logging.channels.security' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
        Log::forgetChannel('security');
        Log::channel('security')->getLogger()->setHandlers([$this->securityLog]);
    }

    // ------------------------------------------------------------------ 1. Sign-in

    public function test_tokens_expire_staff_after_a_working_day_customers_after_months(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-01 08:00:00'));
        User::factory()->create(['phone' => '0911234567', 'password' => 'secret12']);
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        $customer = $this->login('0911234567', 'secret12')->assertOk()->json('data.token');
        $challenge = $this->staffLogin('0910000001', 'secret-123')->assertAccepted()->json('data.challenge');
        $staff = $this->postJson('/api/v1/auth/staff/login/verify', ['challenge' => $challenge, 'code' => $this->sms->lastCodeFor('0910000001')])
            ->assertOk()
            ->json('data.token');

        $this->assertSame('2026-08-30', DB::table('personal_access_tokens')->where('name', 'customer-phone')->value('expires_at') ? CarbonImmutable::parse(DB::table('personal_access_tokens')->where('name', 'customer-phone')->value('expires_at'))->toDateString() : null);

        $this->travelTo(now()->addHours(13));
        $this->app['auth']->forgetGuards();
        $this->withToken($staff)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($customer)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_an_unknown_phone_costs_a_password_check_too(): void
    {
        // Same work whether or not the number has an account: timing reveals nothing.
        Hash::shouldReceive('check')->once()->andReturnFalse();

        $this->login('0919999999', 'whatever1')->assertUnprocessable();
    }

    public function test_old_password_hashes_are_upgraded_at_sign_in(): void
    {
        $user = User::factory()->create(['phone' => '0911234567']);
        DB::table('users')->where('id', $user->id)->update(['password' => password_hash('secret12', PASSWORD_BCRYPT, ['cost' => 10])]);

        $this->login('0911234567', 'secret12')->assertOk();

        // Re-hashed with the configured cost (12 in production; tests use a lighter one for speed).
        $this->assertSame(
            (int) config('hashing.bcrypt.rounds'),
            password_get_info((string) $user->refresh()->getAuthPassword())['options']['cost'],
        );
    }

    public function test_passwords_are_stored_as_bcrypt_hashes(): void
    {
        $user = User::factory()->create(['password' => 'secret12']);
        $stored = (string) DB::table('users')->where('id', $user->id)->value('password');

        $this->assertSame('bcrypt', password_get_info($stored)['algoName']);
        $this->assertSame((int) config('hashing.bcrypt.rounds'), password_get_info($stored)['options']['cost']);
        $this->assertStringNotContainsString('secret12', $stored);
        // Production: 12 rounds unless BCRYPT_ROUNDS says otherwise (security:check refuses less).
        $this->assertStringContainsString('BCRYPT_ROUNDS=12', (string) file_get_contents(base_path('.env.example')));
    }

    public function test_dashboard_sign_in_is_limited_per_phone(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        foreach (range(1, 5) as $_) {
            $this->staffLogin('0910000001', 'guess-1234')->assertUnprocessable();
        }

        $this->staffLogin('0910000001', 'secret-123')->assertTooManyRequests();
        $this->assertLogged('staff_login.failed', 5);
        $this->assertLogged('request.rate_limited');
    }

    public function test_sign_in_guesses_are_capped_per_hour(): void
    {
        User::factory()->create(['phone' => '0911234567', 'password' => 'secret12']);

        foreach (range(1, 4) as $_) {
            foreach (range(1, 5) as $__) {
                $this->login('0911234567', 'guess-123')->assertUnprocessable();
            }
            $this->travelTo(now()->addSeconds(61));
        }

        // 20 wrong guesses this hour: even the right password waits.
        $this->login('0911234567', 'secret12')->assertTooManyRequests();
    }

    // ------------------------------------------------------------------ 8. Monitoring

    public function test_failed_sign_ins_are_logged_with_a_masked_phone_and_no_password(): void
    {
        User::factory()->create(['phone' => '0911234567', 'password' => 'secret12']);

        $this->login('0911234567', 'wrong-pass9')->assertUnprocessable();

        $record = $this->logged('login.failed')[0];
        $this->assertSame('091****567', $record->context['phone']);
        $this->assertTrue($record->context['known']);
        $this->assertStringNotContainsString('wrong-pass9', json_encode($record->context));
    }

    public function test_admin_changes_are_written_to_the_audit_trail(): void
    {
        $customer = $this->customer();

        $this->actingAsUser($this->admin())
            ->patchJson("/api/v1/admin/customers/{$customer->id}", ['is_active' => false])
            ->assertOk();

        $record = $this->logged('admin.action')[0];
        $this->assertSame('api.v1.admin.customers.update', $record->context['action']);
        $this->assertSame(['customer' => $customer->id], $record->context['ids']);
        $this->assertSame(200, $record->context['status']);
    }

    // ------------------------------------------------------------------ 9. Admin

    public function test_customers_cannot_reach_the_dashboard_api(): void
    {
        $this->actingAsUser($this->customer())->getJson('/api/v1/admin/stats')->assertForbidden();
        $this->assertLogged('request.wrong_role');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/admin/stats')->assertUnauthorized();
    }

    public function test_every_dashboard_route_requires_the_admin_role(): void
    {
        $unprotected = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/admin'))
            ->reject(fn ($route) => in_array('auth:sanctum', $route->gatherMiddleware(), true)
                && in_array('role:'.UserRole::Admin->value, $route->gatherMiddleware(), true)
                && in_array(LogAdminActions::class, $route->gatherMiddleware(), true))
            ->map->uri()
            ->values();

        $this->assertSame([], $unprotected->all());
    }

    // ------------------------------------------------------------------ 3. Data

    public function test_a_customer_cannot_read_another_customers_data(): void
    {
        $owner = $this->customer();
        $vehicle = Vehicle::factory()->for($owner)->create();
        $policy = Policy::factory()->for($owner)->create(['vehicle_id' => $vehicle->id]);

        $this->actingAsUser($this->customer());
        $this->getJson("/api/v1/vehicles/{$vehicle->id}")->assertForbidden();
        $this->getJson("/api/v1/policies/{$policy->id}")->assertForbidden();
        $this->get("/api/v1/policies/{$policy->id}/pdf")->assertForbidden();
    }

    public function test_search_input_cannot_change_the_query(): void
    {
        Policy::factory()->count(2)->create();

        $this->actingAsUser($this->admin())
            ->getJson('/api/v1/admin/policies?search='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // ------------------------------------------------------------------ 7. XSS

    public function test_the_public_verification_page_escapes_what_was_typed(): void
    {
        // Shown again with an error (422), with what was typed escaped.
        $html = $this->get('/verify?policy_no='.urlencode('<script>alert(1)</script>').'&plate_no='.urlencode('"><img src=x onerror=alert(1)>'))
            ->assertStatus(422)
            ->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
    }

    // ------------------------------------------------------------------ 13 / 14. CORS and headers

    public function test_json_answers_carry_the_security_headers(): void
    {
        $response = $this->getJson('/api/v1/products')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
        $response->assertHeaderMissing('X-Powered-By');
        $response->assertHeaderMissing('Strict-Transport-Security'); // plain http in tests
    }

    public function test_web_pages_may_not_run_scripts_and_https_is_enforced(): void
    {
        $page = $this->get('https://localhost/verify')->assertOk();

        $this->assertStringContainsString("script-src 'none'", (string) $page->headers->get('Content-Security-Policy'));
        $page->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $page->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
    }

    public function test_signed_in_answers_are_never_cached(): void
    {
        $this->withToken($this->customer()->createToken('x')->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_only_listed_websites_may_call_the_api_from_a_browser(): void
    {
        config(['cors.allowed_origins' => ['https://admin.alarabia.ly'], 'cors.allowed_origins_patterns' => []]);

        $this->preflight('https://admin.alarabia.ly')
            ->assertHeader('Access-Control-Allow-Origin', 'https://admin.alarabia.ly');

        // Another site never gets its own address back, so the browser refuses it the answer.
        $this->assertNotSame('https://evil.example', $this->preflight('https://evil.example')->headers->get('Access-Control-Allow-Origin'));

        $this->assertFalse((bool) config('cors.supports_credentials'));
    }

    public function test_during_development_this_computer_and_the_local_network_are_allowed(): void
    {
        $this->preflight('http://localhost:51234')->assertHeader('Access-Control-Allow-Origin', 'http://localhost:51234');
        $this->preflight('http://192.168.1.15:8080')->assertHeader('Access-Control-Allow-Origin', 'http://192.168.1.15:8080');
        $this->preflight('https://evil.example')->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    // ------------------------------------------------------------------ 15 / 16. Cookies and CSRF

    public function test_cookies_are_http_only_and_secure_in_production(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        // Defaults when .env says nothing: encrypted, and HTTPS-only on the live server.
        $source = (string) file_get_contents(config_path('session.php'));
        $this->assertStringContainsString("'encrypt' => env('SESSION_ENCRYPT', true)", $source);
        $this->assertStringContainsString("'secure' => env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')", $source);
    }

    public function test_web_forms_are_csrf_protected_and_the_api_uses_no_cookies(): void
    {
        $web = app('router')->getMiddlewareGroups()['web'];
        $api = app('router')->getMiddlewareGroups()['api'];

        $this->assertContains(ValidateCsrfToken::class, $web);
        $this->assertContains('web', Route::getRoutes()->getByName('payments.simulator.complete')->gatherMiddleware());
        // Bearer tokens only: no session cookie, so no cross-site request can act as the user.
        $this->assertEmpty(array_filter($api, fn ($middleware) => str_contains((string) $middleware, 'StartSession')));
        $this->postJson('/api/v1/auth/me')->assertStatus(405);
    }

    // ------------------------------------------------------------------ 17. Password reset codes

    public function test_a_reset_code_works_once_and_expires(): void
    {
        User::factory()->create(['phone' => '0911234567', 'password' => 'old-pass1']);

        $this->postJson('/api/v1/auth/password/forgot', ['phone' => '0911234567'])->assertOk();
        $code = $this->sms->lastCodeFor('0911234567');

        $this->reset('0911234567', $code, 'new-pass1')->assertOk();
        $this->reset('0911234567', $code, 'new-pass2')->assertUnprocessable(); // used

        $this->travelTo(now()->addMinutes(2));
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => '0911234567'])->assertOk();
        $late = $this->sms->lastCodeFor('0911234567');
        $this->travelTo(now()->addMinutes(6));

        $this->reset('0911234567', $late, 'new-pass3')->assertUnprocessable(); // expired after 5 minutes
        $this->assertLogged('password.reset');
    }

    // ------------------------------------------------------------------ 18. Uploads

    public function test_uploads_accept_real_images_only_and_limit_their_size(): void
    {
        Storage::fake(config('insurance.uploads.disk'));
        $this->actingAsUser($customer = $this->customer());

        $svg = UploadedFile::fake()->createWithContent('id.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');
        // A real upload (type read from the content, as on the server): PHP code named .jpg.
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, '<?php system($_GET["c"]); ?>');
        $script = new UploadedFile($path, 'id.jpg', null, null, true);
        $huge = UploadedFile::fake()->image('id.jpg')->size(6000);
        $tiny = UploadedFile::fake()->image('id.jpg', 20, 20);

        foreach ([$svg, $script, $huge, $tiny] as $file) {
            $this->post('/api/v1/me/documents', ['id_image' => $file])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('id_image');
        }

        $this->post('/api/v1/me/documents', ['id_image' => UploadedFile::fake()->image('id.jpg', 800, 500)])->assertOk();

        // Stored privately under a random name, never in the public web folder.
        $path = (string) $customer->refresh()->id_image;
        $this->assertStringStartsWith("users/{$customer->id}/documents/", $path);
        $this->assertStringNotContainsString('id.jpg', $path);
        $this->assertNotSame('public', config('insurance.uploads.disk'));
    }

    public function test_private_files_need_a_valid_signed_link(): void
    {
        $customer = $this->customer();

        $this->get("/api/v1/files/users/{$customer->id}/id_image")->assertForbidden();
        $this->assertLogged('request.bad_signature');
    }

    // ------------------------------------------------------------------ 12. Rate limits

    public function test_public_endpoints_are_rate_limited(): void
    {
        foreach (range(1, 120) as $_) {
            $this->getJson('/api/v1/products')->assertOk();
        }

        $this->getJson('/api/v1/products')->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_the_app_download_page_exists_only_during_local_development(): void
    {
        $this->get('/app')->assertNotFound();
        $this->get('/app/download')->assertNotFound();
    }

    // ------------------------------------------------------------------ 20. Debug

    public function test_internal_errors_are_hidden_when_debug_is_off(): void
    {
        Route::get('api/v1/test-boom', fn () => throw new RuntimeException('database password is hunter2'));

        config(['app.debug' => false]);
        $response = $this->getJson('/api/v1/test-boom')->assertStatus(500);

        $this->assertStringNotContainsString('hunter2', $response->getContent());
        $this->assertStringNotContainsString('RuntimeException', $response->getContent());
    }

    // ------------------------------------------------------------------ 11 / 20 / 23. Launch check

    public function test_the_launch_check_refuses_unsafe_settings(): void
    {
        config(['app.debug' => true, 'insurance.otp.fixed_code' => '123456']);

        $this->artisan('security:check')
            ->expectsOutputToContain('APP_DEBUG=true shows internal errors')
            ->expectsOutputToContain('OTP_FIXED_CODE must be empty')
            ->assertFailed();
    }

    public function test_the_launch_check_passes_with_production_settings(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.url' => 'https://api.alarabia.ly',
            'logging.channels.stack.channels' => ['daily'],
            'logging.channels.daily.level' => 'warning',
            'logging.default' => 'stack',
            'insurance.otp.fixed_code' => null,
            'insurance.auth.verify_phone_on_register' => true,
            'insurance.sms.driver' => 'resala',
            'insurance.sms.resala.test' => false,
            'insurance.sms.resala.api_key' => 'rsl_test',
            'payments.default' => 'dpay',
            'payments.gateways.simulator.enabled' => false,
            'payments.gateways.dpay.sandbox' => false,
            'payments.gateways.dpay.token' => 'tk',
            'payments.gateways.dpay.webhook_secret' => 'whsec',
            'cors.allowed_origins' => ['https://admin.alarabia.ly'],
            'session.secure' => true,
            'insurance.auth.staff_two_factor' => true,
            'insurance.verification_secret' => 'long-random-secret',
            'insurance.regulator.mode' => 'live',
            'insurance.regulator.api_key' => 'msk_test',
            'database.default' => 'mysql',
            'database.connections.mysql.username' => 'alarabia',
            'database.connections.mysql.password' => 'strong-password',
            'queue.default' => 'database',
            'hashing.bcrypt.rounds' => 12,
        ]);

        try {
            $this->artisan('security:check')->expectsOutputToContain('Ready: no problems')->assertSuccessful();
        } finally {
            config(['database.default' => 'sqlite']);
        }
    }

    // ------------------------------------------------------------------ Helpers

    private function login(string $phone, string $password): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['phone' => $phone, 'password' => $password, 'device_name' => 'customer-phone']);
    }

    private function staffLogin(string $phone, string $password): TestResponse
    {
        return $this->postJson('/api/v1/auth/staff/login', ['phone' => $phone, 'password' => $password, 'device_name' => 'dashboard']);
    }

    private function reset(string $phone, string $code, string $password): TestResponse
    {
        return $this->postJson('/api/v1/auth/password/reset', [
            'phone' => $phone,
            'code' => $code,
            'password' => $password,
            'password_confirmation' => $password,
            'device_name' => 'x',
        ]);
    }

    private function preflight(string $origin): TestResponse
    {
        return $this->call('OPTIONS', '/api/v1/products', [], [], [], [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ]);
    }

    /** @return list<LogRecord> */
    private function logged(string $event): array
    {
        return array_values(array_filter($this->securityLog->getRecords(), fn (LogRecord $record) => $record->message === $event));
    }

    private function assertLogged(string $event, ?int $times = null): void
    {
        $count = count($this->logged($event));

        $times === null
            ? $this->assertGreaterThan(0, $count, "\"{$event}\" was not logged")
            : $this->assertSame($times, $count, "\"{$event}\" logged {$count} times");
    }
}
