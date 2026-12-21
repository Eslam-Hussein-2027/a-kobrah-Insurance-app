<?php

use App\Models\CoverageType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * وثيقة تأمين المركبات الآلية الموحدة: a coverage type priced as the compulsory premium + 100 LYD.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('coverage_types')->where('code', CoverageType::UNIFIED)->exists()) {
            return;
        }

        DB::table('coverage_types')->insert([
            'code' => CoverageType::UNIFIED,
            ...CoverageType::UNIFIED_DEFAULTS,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Kept while policies use it. */
    public function down(): void
    {
        $id = DB::table('coverage_types')->where('code', CoverageType::UNIFIED)->value('id');

        if ($id !== null && ! DB::table('policies')->where('coverage_type_id', $id)->exists()) {
            DB::table('coverage_types')->where('id', $id)->delete();
        }
    }
};
