<?php

namespace Database\Seeders;

use App\Models\ShopSetting;
use Illuminate\Database\Seeder;

class ShopSettingSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/legal/terms_en.txt');
        $text = is_readable($path) ? trim((string) file_get_contents($path)) : '';
        if ($text === '') {
            return;
        }

        // EN is the legal source of truth (FEAT-1706). CA/ES get the same text until FEAT-1708.
        ShopSetting::set(ShopSetting::KEY_TERMS_EN, $text);
        ShopSetting::set(ShopSetting::KEY_TERMS_CA, $text);
        ShopSetting::set(ShopSetting::KEY_TERMS_ES, $text);
    }
}
