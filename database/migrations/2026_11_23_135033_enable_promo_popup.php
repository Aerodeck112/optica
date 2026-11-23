<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Pornește popup-ul promoțional (GTA VI pe PlayStation, 15 lei / oră). Textele rămân cele implicite din setări
 * și se pot schimba din Setări → Site. Dacă cineva l-a setat deja (pornit sau oprit), nu se atinge.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->where('key', 'site.promo_popup')->exists()) {
            return;
        }
        DB::table('settings')->insert(['key' => 'site.promo_popup', 'value' => '1', 'is_encrypted' => false, 'created_at' => now(), 'updated_at' => now()]);
        Cache::forget('aw.settings.v1');
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'site.promo_popup')->delete();
        Cache::forget('aw.settings.v1');
    }
};
