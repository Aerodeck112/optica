<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Glasses orders and payments were removed from the platform (D-029): the clinic keeps them in another
 * program. Their tables, permissions and message rules go with them. Rolled back only from the backup that
 * every update takes first (the application never runs down() on real data).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('messages') && Schema::hasColumn('messages', 'order_id')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropConstrainedForeignId('order_id');
            });
        }

        // Children first: payments point to orders and service charges.
        foreach (['payments', 'service_charges', 'order_events', 'order_items', 'orders'] as $tableName) {
            Schema::dropIfExists($tableName);
        }

        // Permissions that no longer exist, and the role that only served accounting.
        $permissionIds = DB::table('permissions')->where(fn ($q) => $q->where('key', 'like', 'orders.%')->orWhere('key', 'like', 'payments.%')->orWhere('key', 'reports.financial'))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        $financeRole = DB::table('roles')->where('key', 'finance')->value('id');
        if ($financeRole && ! DB::table('role_user')->where('role_id', $financeRole)->exists()) {
            DB::table('permission_role')->where('role_id', $financeRole)->delete();
            DB::table('roles')->where('id', $financeRole)->delete();
        }

        // The "order ready" message and the financial report.
        DB::table('message_rules')->where('type', 'order_ready')->delete();
        DB::table('message_templates')->where('type', 'order_ready')->delete();
        DB::table('report_subscriptions')->where('report', 'financial')->delete();
        DB::table('report_exports')->where('report', 'financial')->delete();
    }

    public function down(): void
    {
        // Intentionally empty: the data is restored from the update backup.
    }
};
