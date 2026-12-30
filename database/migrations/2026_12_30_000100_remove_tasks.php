<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The tasks list was removed at the clinic's request (D-030): staff do not use it. The table and its
 * permission go with it. Rolled back only from the backup that every update takes first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tasks');

        $ids = DB::table('permissions')->where('key', 'tasks.manage')->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // Intentionally empty: the data is restored from the update backup.
    }
};
