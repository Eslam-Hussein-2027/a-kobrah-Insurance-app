<?php

namespace Database\Seeders;

use App\Enums\PersonRelationship;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One demo account per role (local/staging only). All log in via OTP;
 * with OTP_FIXED_CODE=123456 in local .env the code is always 123456.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['role' => UserRole::Admin, 'name' => 'مدير النظام', 'phone' => '0910000001', 'national_id' => '119900000011'],
            ['role' => UserRole::Surveyor, 'name' => 'أحمد المعاين', 'phone' => '0910000002', 'national_id' => '119880000022'],
            ['role' => UserRole::Customer, 'name' => 'محمد العميل', 'phone' => '0910000003', 'national_id' => '119950000033'],
            ['role' => UserRole::Workshop, 'name' => 'ورشة النور', 'phone' => '0910000004', 'national_id' => null],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(['phone' => $account['phone']], [
                'name' => $account['name'],
                'national_id' => $account['national_id'],
                // Demo only. Customer signs in to the app with 123456, staff to the dashboard with "password".
                'password' => $account['role'] === UserRole::Customer ? '123456' : 'password',
                'address' => 'بنغازي - ليبيا',
                'phone_verified_at' => now(),
                'is_active' => true,
            ]);

            $user->assignPrimaryRole($account['role']);

            if ($account['role'] === UserRole::Customer) {
                $user->vehicles()->updateOrCreate(['vin' => 'JTDBR32E720123456'], [
                    'owner_name' => $account['name'],
                    'owner_address' => 'بنغازي - ليبيا',
                    'color' => 'white',
                    'country_of_origin' => 'japan',
                    'license_purpose' => 'private',
                    'seats' => 5,
                    'horsepower' => 12,
                    'licensing_authority' => 'benghazi',
                    'plate_no' => '5-123456',
                    'make' => 'Toyota',
                    'model' => 'Corolla',
                    'year' => 2019,
                    'engine_cc' => 1600,
                ]);

                $user->insuredPersons()->updateOrCreate(['full_name' => $account['name']], [
                    'relationship' => PersonRelationship::Self,
                    'birth_date' => '1995-03-14',
                    'passport_no' => 'LY1234567',
                    'national_id' => $account['national_id'],
                ]);
            }
        }
    }
}
