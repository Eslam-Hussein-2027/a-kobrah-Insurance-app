<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Console\Command;

/**
 * Create or update a dashboard (staff) account from the server's command line: the first admin on a
 * new server, a new phone for the sign-in codes, or a new password. The password is typed hidden.
 *
 *   php artisan staff:account
 */
class StaffAccount extends Command
{
    protected $signature = 'staff:account {--phone= : Mobile that receives the sign-in codes (09XXXXXXXX)} {--name=} {--role=admin}';

    protected $description = 'Create or update a dashboard account (phone for the sign-in code, hidden password)';

    /** Demo staff accounts from DemoUserSeeder: their numbers are not real phones. */
    private const DEMO_STAFF_PHONES = ['0910000001', '0910000002', '0910000004'];

    private const MIN_PASSWORD = 10;

    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->option('role'));

        if ($role === null || $role === UserRole::Customer) {
            $this->error('--role must be admin, surveyor or workshop.');

            return self::FAILURE;
        }

        $phone = $this->askPhone();
        $user = User::query()->where('phone', $phone)->first();

        if ($user?->role === UserRole::Customer) {
            $this->error('This number belongs to a customer account. Use another number for the dashboard.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Name', $user?->name ?? 'مدير النظام'));
        $password = $this->askPassword();

        $creating = $user === null;
        $user ??= new User;
        $user->forceFill([
            'name' => trim($name),
            'phone' => $phone,
            'password' => $password,
            'is_active' => true,
            'phone_verified_at' => now(),
        ])->save();
        $user->assignPrimaryRole($role);

        // A new password signs the account out everywhere.
        $user->tokens()->delete();

        SecurityLog::info($creating ? 'staff_account.created' : 'staff_account.updated', ['user_id' => $user->id, 'role' => $role->value, 'by' => 'console']);
        $this->info(($creating ? 'Created' : 'Updated')." {$role->value} account {$phone}. Sign-in codes go to this number.");

        $this->offerToDisableDemoAccounts($phone);

        return self::SUCCESS;
    }

    private function askPhone(): string
    {
        $pattern = (string) config('insurance.validation.phone_regex');
        $phone = (string) $this->option('phone');

        while (preg_match($pattern, $phone) !== 1) {
            if ($phone !== '') {
                $this->warn('Use a Libyan mobile like 0912345678 (091–094).');
            }
            $phone = trim((string) $this->ask('Mobile for the sign-in codes (09XXXXXXXX)'));
        }

        return $phone;
    }

    private function askPassword(): string
    {
        while (true) {
            $password = (string) $this->secret('Password (at least '.self::MIN_PASSWORD.' characters, hidden)');

            if (mb_strlen($password) < self::MIN_PASSWORD) {
                $this->warn('Too short.');

                continue;
            }

            if ($password !== (string) $this->secret('Password again')) {
                $this->warn('The two passwords are different.');

                continue;
            }

            return $password;
        }
    }

    /** The demo dashboard accounts would text their codes to numbers that are not ours. */
    private function offerToDisableDemoAccounts(string $keep): void
    {
        $demo = User::query()
            ->whereIn('phone', array_diff(self::DEMO_STAFF_PHONES, [$keep]))
            ->where('role', '!=', UserRole::Customer)
            ->where('is_active', true)
            ->get();

        if ($demo->isEmpty() || ! $this->confirm('Switch off the demo dashboard accounts ('.$demo->pluck('phone')->implode(', ').')?', true)) {
            return;
        }

        foreach ($demo as $account) {
            $account->forceFill(['is_active' => false])->save();
            $account->tokens()->delete();
        }

        $this->info('Demo dashboard accounts switched off.');
    }
}
