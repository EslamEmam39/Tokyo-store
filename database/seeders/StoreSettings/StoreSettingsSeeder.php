<?php

namespace Database\Seeders\StoreSettings;

use App\Models\StoreSettings\StoreSetting;
use Illuminate\Database\Seeder;

class StoreSettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (StoreSetting::whereKey(1)->exists()) {
            return;
        }

        $setting = new StoreSetting([
            'name' => ['en' => 'TOKYO', 'ar' => 'طوكيو'],
            'tagline' => ['en' => 'BRAND SHOES', 'ar' => 'براند شوز'],
            'footer_description' => ['en' => 'Step up your style. Own every step. We engineer and curate premium sneakers for culture, court, and street.', 'ar' => 'ارتقِ بأسلوبك واكتشف أحذية مختارة لكل خطوة.'],
            'logo' => null,
        ]);
        $setting->id = 1;
        $setting->save();
    }
}
