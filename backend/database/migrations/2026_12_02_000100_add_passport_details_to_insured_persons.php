<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Travellers carry what their passport says: the three names and the surname, gender, nationality
 * and place of birth. The relationship to the customer is no longer asked. Policies keep the
 * nationality and gender of each traveller with the rest of the snapshot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insured_persons', function (Blueprint $table) {
            $table->string('surname', 60)->nullable()->after('full_name');
            $table->string('gender', 10)->nullable()->after('surname');
            $table->string('nationality', 2)->nullable()->after('gender');
            $table->string('birth_place', 100)->nullable()->after('birth_date');
            $table->string('relationship', 20)->nullable()->change();
        });

        Schema::table('policy_travellers', function (Blueprint $table) {
            $table->string('full_name', 170)->change();
            $table->string('gender', 10)->nullable()->after('full_name');
            $table->string('nationality', 2)->nullable()->after('gender');
        });
    }

    public function down(): void
    {
        Schema::table('policy_travellers', function (Blueprint $table) {
            $table->dropColumn(['gender', 'nationality']);
            $table->string('full_name', 100)->change();
        });

        Schema::table('insured_persons', function (Blueprint $table) {
            $table->dropColumn(['surname', 'gender', 'nationality', 'birth_place']);
            $table->string('relationship', 20)->nullable(false)->change();
        });
    }
};
