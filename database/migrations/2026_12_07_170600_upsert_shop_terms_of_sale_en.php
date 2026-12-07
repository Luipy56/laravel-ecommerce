<?php

use App\Models\ShopSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Upsert distance-selling Terms of Sale (EN source of truth) into shop_settings.
 * CA/ES receive the same EN body temporarily until FEAT-1708 translates them.
 * Safe on long-lived prod/stage DBs (updateOrCreate only; no wipe).
 */
return new class extends Migration
{
    public function up(): void
    {
        $path = database_path('data/legal/terms_en.txt');
        $text = is_readable($path) ? trim((string) file_get_contents($path)) : '';
        if ($text === '') {
            return;
        }

        ShopSetting::set(ShopSetting::KEY_TERMS_EN, $text);
        ShopSetting::set(ShopSetting::KEY_TERMS_CA, $text);
        ShopSetting::set(ShopSetting::KEY_TERMS_ES, $text);
    }

    public function down(): void
    {
        // Intentionally empty: do not delete legal content on rollback.
    }
};
