<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Printed on the regulator's compulsory motor policy: horsepower (القوة بالحصان, from the
 * registration) and payload in tonnes (الحمولة, goods vehicles only).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedSmallInteger('horsepower')->nullable()->after('engine_cc');
            $table->decimal('payload_tons', 6, 2)->nullable()->after('seats');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['horsepower', 'payload_tons']);
        });
    }
};
