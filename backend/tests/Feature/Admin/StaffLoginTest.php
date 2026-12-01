<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $phone, string $password): TestResponse
    {
        return $this->postJson('/api/v1/auth/staff/login', [
            'phone' => $phone,
            'password' => $password,
            'device_name' => 'dashboard',
        ]);
    }

    private function verify(string $challenge, string $code): TestResponse
    {
        return $this->postJson('/api/v1/auth/staff/login/verify', ['challenge' => $challenge, 'code' => $code]);
    }

    public function test_admin_signs_in_with_password_then_the_texted_code(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        // Step 1: the right password texts a code; no token yet.
        $challenge = $this->login('+218 91 000 0001', 'secret-123')
            ->assertAccepted()
            ->assertJsonPath('data.two_factor_required', true)
            ->assertJsonPath('data.phone_hint', '091****001')
            ->assertJsonPath('data.expires_in', 300)
            ->assertJsonPath('message', 'أرسلنا رمز تحقق إلى جوالك، أدخله لإكمال الدخول.')
            ->assertJsonMissingPath('data.token')
            ->json('data.challenge');
        $this->assertSame(0, DB::table('personal_access_tokens')->count());

        // Step 2: the code gives the token.
        $token = $this->verify($challenge, $this->sms->lastCodeFor('0910000001'))
            ->assertOk()
            ->assertJsonPath('data.user.role.value', 'admin')
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/admin/stats')->assertOk();
    }

    public function test_a_stolen_password_is_not_enough(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);
        $challenge = $this->login('0910000001', 'secret-123')->json('data.challenge');

        $this->verify($challenge, '000000')
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', __('messages.otp.invalid'));

        // A made-up challenge is refused even with the real code.
        $this->verify(str_repeat('a', 64), $this->sms->lastCodeFor('0910000001'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', __('messages.auth.staff_challenge_expired'));
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_the_code_locks_after_five_wrong_tries(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);
        $challenge = $this->login('0910000001', 'secret-123')->json('data.challenge');
        $code = $this->sms->lastCodeFor('0910000001');
        $wrong = $code === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $_) {
            $this->verify($challenge, $wrong)->assertUnprocessable();
        }

        $this->verify($challenge, $code)->assertUnprocessable(); // locked, even the right code
    }

    public function test_the_challenge_works_once_and_expires(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        $challenge = $this->login('0910000001', 'secret-123')->json('data.challenge');
        $code = $this->sms->lastCodeFor('0910000001');
        $this->verify($challenge, $code)->assertOk();
        $this->verify($challenge, $code)->assertUnprocessable();

        $this->travelTo(now()->addMinutes(2));
        $late = $this->login('0910000001', 'secret-123')->json('data.challenge');
        $lateCode = $this->sms->lastCodeFor('0910000001');
        $this->travelTo(now()->addMinutes(6));
        $this->verify($late, $lateCode)->assertUnprocessable();
    }

    public function test_a_wrong_password_texts_nothing(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        $this->login('0910000001', 'wrong-pass')->assertUnprocessable();

        $this->assertNull($this->sms->lastCodeFor('0910000001'));
    }

    public function test_two_step_sign_in_can_be_switched_off(): void
    {
        config(['insurance.auth.staff_two_factor' => false]);
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        $this->login('0910000001', 'secret-123')->assertOk()->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_wrong_password_is_rejected_with_a_generic_message(): void
    {
        User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'secret-123']);

        $this->login('0910000001', 'wrong')
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'رقم الهاتف أو كلمة المرور غير صحيحة.');

        $this->login('0919999999', 'secret-123')
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'رقم الهاتف أو كلمة المرور غير صحيحة.');
    }

    public function test_customers_cannot_use_the_dashboard_login(): void
    {
        User::factory()->create(['phone' => '0911234567', 'password' => 'secret-123']);

        $this->login('0911234567', 'secret-123')->assertUnprocessable();
    }

    public function test_disabled_staff_cannot_log_in(): void
    {
        User::factory()->role(UserRole::Admin)->inactive()->create(['phone' => '0910000001', 'password' => 'secret-123']);

        $this->login('0910000001', 'secret-123')->assertUnprocessable();
        $this->assertNull($this->sms->lastCodeFor('0910000001')); // no code for a blocked account
    }

    public function test_the_first_admin_is_created_from_the_command_line(): void
    {
        $demo = User::factory()->role(UserRole::Admin)->create(['phone' => '0910000001', 'password' => 'password']);

        $this->artisan('staff:account', ['--phone' => '0925551234', '--name' => 'إسلام'])
            ->expectsQuestion('Password (at least 10 characters, hidden)', 'short')
            ->expectsQuestion('Password (at least 10 characters, hidden)', 'a-strong-pass-1')
            ->expectsQuestion('Password again', 'a-strong-pass-1')
            ->expectsConfirmation('Switch off the demo dashboard accounts (0910000001)?', 'yes')
            ->expectsOutputToContain('Created admin account 0925551234')
            ->assertSuccessful();

        $admin = User::query()->where('phone', '0925551234')->sole();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($demo->refresh()->is_active);

        $this->login('0925551234', 'a-strong-pass-1')->assertAccepted();
    }

    public function test_the_command_refuses_a_customers_number(): void
    {
        User::factory()->create(['phone' => '0911234567']);

        $this->artisan('staff:account', ['--phone' => '0911234567'])
            ->expectsOutputToContain('belongs to a customer')
            ->assertFailed();
    }

    public function test_customers_cannot_reach_admin_endpoints(): void
    {
        $this->actingAsUser($this->customer());

        $this->getJson('/api/v1/admin/stats')->assertForbidden();
        $this->getJson('/api/v1/admin/policies')->assertForbidden();
        $this->getJson('/api/v1/admin/pricing')->assertForbidden();
    }
}
