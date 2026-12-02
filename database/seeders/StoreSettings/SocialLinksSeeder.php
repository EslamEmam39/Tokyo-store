<?php

namespace Database\Seeders\StoreSettings;

use App\Models\StoreSettings\SocialLink;
use Illuminate\Database\Seeder;

class SocialLinksSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['instagram', 'facebook', 'tiktok'] as $index => $platform) {
            SocialLink::firstOrCreate(['platform' => $platform], ['sort_order' => $index, 'is_active' => false]);
        }
    }
}
