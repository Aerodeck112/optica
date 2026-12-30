<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D-031: the appointment step is set per location (20 minutes; 30 at Piața Republicii), and a schedule
 * can be flagged as "weekly" – a program written for one specific week that replaces the basic schedule
 * of that specialist in that location for that week.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->unsignedSmallInteger('slot_minutes')->nullable()->after('confirmation_mode');
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->boolean('is_weekly')->default(false)->after('is_active');
        });

        DB::table('locations')->whereNull('slot_minutes')->update(['slot_minutes' => 20]);
        DB::table('locations')->where('code', 'tgm-republicii-5')->update(['slot_minutes' => 30]);
    }

    public function down(): void
    {
        Schema::table('schedules', fn (Blueprint $table) => $table->dropColumn('is_weekly'));
        Schema::table('locations', fn (Blueprint $table) => $table->dropColumn('slot_minutes'));
    }
};
