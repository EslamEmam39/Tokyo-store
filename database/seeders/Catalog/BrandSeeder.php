<?php

namespace Database\Seeders\Catalog;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['nike', 'Nike', 'نايكي'], ['adidas', 'Adidas', 'أديداس']] as [$slug, $en, $ar]) {
            Brand::firstOrCreate(['slug' => $slug], ['name' => ['en' => $en, 'ar' => $ar], 'is_active' => true]);
        }
    }
}
