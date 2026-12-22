<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When cover actually begins: never before the policy period starts, and at the earliest a set time
 * after issuance (company rule, insurance.policy.activation_delay_hours). Empty for policies issued
 * before the rule: their cover begins with the period.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dateTime('effective_at')->nullable()->after('issued_at');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn('effective_at');
        });
    }
};
