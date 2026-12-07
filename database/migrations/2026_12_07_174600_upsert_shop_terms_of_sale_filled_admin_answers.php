<?php

use App\Models\ShopSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Upsert Terms of Sale after client admin answers (DPO/withdrawal/returns/warranty fill).
 * Safe on long-lived prod/stage DBs (updateOrCreate only; no wipe).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ShopSetting::KEY_TERMS_EN => 'terms_en.txt',
            ShopSetting::KEY_TERMS_CA => 'terms_ca.txt',
            ShopSetting::KEY_TERMS_ES => 'terms_es.txt',
        ] as $key => $file) {
            $path = database_path('data/legal/'.$file);
            $text = is_readable($path) ? trim((string) file_get_contents($path)) : '';
            if ($text === '') {
                continue;
            }
            ShopSetting::set($key, $text);
        }
    }

    public function down(): void
    {
        // Intentionally empty: do not delete legal content on rollback.
    }
};
