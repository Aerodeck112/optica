<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Campania de decembrie: 75 lei de participant în loc de 90 lei pentru sesiunile jucate între 1 și 31 decembrie 2026.
 * Prețul special se adaugă la pachetele per participant care costă acum 90 lei (se vede în Catalog → Pachete → „Prețuri speciale”),
 * iar popup-ul de pe site trece pe campanie (Setări → Site; textele GTA VI se pot pune la loc oricând de acolo).
 */
return new class extends Migration
{
    private const LABEL = 'Campanie decembrie';

    public function up(): void
    {
        $now = now();
        $packageIds = DB::table('packages')->where('pricing_model', 'per_person')->where('price_minor', 9000)->pluck('id');

        foreach ($packageIds as $packageId) {
            if (DB::table('price_rules')->where('package_id', $packageId)->where('label', self::LABEL)->exists()) {
                continue;
            }
            DB::table('price_rules')->insert([
                'package_id' => $packageId,
                'label' => self::LABEL,
                'valid_from' => '2026-12-01',
                'valid_until' => '2026-12-31',
                'price_minor' => 7500,
                'priority' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $settings = [
            'site.promo_popup' => '1',
            'site.promo_popup_style' => 'calendar',
            'site.promo_popup_kicker' => 'Campania de decembrie',
            'site.promo_popup_title' => '75 lei',
            'site.promo_popup_price' => '90 lei',
            'site.promo_popup_subtitle' => 'de participant, pentru sesiunile VR jucate în decembrie',
            'site.promo_popup_cta' => 'Rezervă în decembrie',
            'site.promo_popup_link' => '',
            'site.promo_popup_until' => '2026-12-31',
            'site.promo_popup_note' => 'Prețul de 75 lei de participant se aplică sesiunilor programate între 1 și 31 decembrie 2026.',
        ];
        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'is_encrypted' => false, 'created_at' => $now, 'updated_at' => $now]);
        }
        Cache::forget('aw.settings.v1');
    }

    public function down(): void
    {
        DB::table('price_rules')->where('label', self::LABEL)->where('valid_from', '2026-12-01')->delete();
        DB::table('settings')->where('key', 'site.promo_popup_style')->update(['value' => 'sunset']);
        Cache::forget('aw.settings.v1');
    }
};
