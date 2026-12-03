<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Travel policies issued through Euro Assist's travel policy system: its id, number and state, and the
 * travellers' names kept apart (Euro Assist asks for first and last name).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->string('euroassist_policy_id', 64)->nullable()->after('regulator_attempted_at');
            $table->string('euroassist_policy_no', 64)->nullable()->after('euroassist_policy_id');
            $table->string('euroassist_status', 20)->nullable()->after('euroassist_policy_no');
            $table->text('euroassist_error')->nullable()->after('euroassist_status');
            $table->unsignedSmallInteger('euroassist_attempts')->default(0)->after('euroassist_error');
            $table->timestamp('euroassist_attempted_at')->nullable()->after('euroassist_attempts');
            $table->index(['status', 'euroassist_status']);
        });

        Schema::table('policy_travellers', function (Blueprint $table) {
            $table->string('first_name', 120)->nullable()->after('full_name');
            $table->string('last_name', 60)->nullable()->after('first_name');
        });
    }

    public function down(): void
    {
        Schema::table('policy_travellers', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name']);
        });

        Schema::table('policies', function (Blueprint $table) {
            $table->dropIndex(['status', 'euroassist_status']);
            $table->dropColumn([
                'euroassist_policy_id',
                'euroassist_policy_no',
                'euroassist_status',
                'euroassist_error',
                'euroassist_attempts',
                'euroassist_attempted_at',
            ]);
        });
    }
};
