<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link with the Insurance Supervisory Authority (LISA API):
 * - vehicles keep their official class (main type, specific and detail model), which sets the premium;
 * - policies keep the authority's policy id and printed number, and the state of issuing there;
 * - amounts get 3 decimals: the authority's totals are exact to the dirham (e.g. 110.275 LYD).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->json('regulator_class')->nullable()->after('licensing_authority');
        });

        Schema::table('policies', function (Blueprint $table) {
            $table->decimal('premium', 12, 3)->change();

            $table->string('regulator_policy_id', 50)->nullable()->unique()->after('issued_at');
            $table->string('regulator_policy_no', 50)->nullable()->unique()->after('regulator_policy_id');
            // pending | unknown | failed | issued | cancelled (see App\Enums\RegulatorStatus)
            $table->string('regulator_status', 20)->nullable()->index()->after('regulator_policy_no');
            $table->text('regulator_error')->nullable()->after('regulator_status');
            $table->unsignedSmallInteger('regulator_attempts')->default(0)->after('regulator_error');
            $table->timestamp('regulator_attempted_at')->nullable()->after('regulator_attempts');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 12, 3)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->change();
        });

        Schema::table('policies', function (Blueprint $table) {
            $table->dropUnique(['regulator_policy_id']);
            $table->dropUnique(['regulator_policy_no']);
            $table->dropIndex(['regulator_status']);
            $table->dropColumn([
                'regulator_policy_id',
                'regulator_policy_no',
                'regulator_status',
                'regulator_error',
                'regulator_attempts',
                'regulator_attempted_at',
            ]);
            $table->decimal('premium', 12, 2)->change();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('regulator_class');
        });
    }
};
