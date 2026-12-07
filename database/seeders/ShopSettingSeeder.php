<?php

namespace Database\Seeders;

use App\Models\ShopSetting;
use Illuminate\Database\Seeder;

class ShopSettingSeeder extends Seeder
{
    public function run(): void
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
}
