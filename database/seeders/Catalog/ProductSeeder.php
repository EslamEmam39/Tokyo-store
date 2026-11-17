<?php

namespace Database\Seeders\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $guide = SizeGuide::where('name', 'Sample shoe size guide')->firstOrFail();
        foreach ([['sample-air-force', 'Air Force (Sample)', 'إير فورس (تجريبي)', 'nike', 'sneakers', 450000], ['sample-ultraboost', 'Ultraboost (Sample)', 'ألترا بوست (تجريبي)', 'adidas', 'running', 600000]] as [$slug, $en, $ar, $brand, $category, $price]) {
            Product::firstOrCreate(['slug' => $slug], [
                'name' => ['en' => $en, 'ar' => $ar],
                'description' => ['en' => 'Sample product for local testing.', 'ar' => 'منتج تجريبي للاختبار المحلي.'],
                'brand_id' => Brand::where('slug', $brand)->firstOrFail()->id,
                'category_id' => Category::where('slug', $category)->firstOrFail()->id,
                'size_guide_id' => $guide->id,
                'price_piasters' => $price,
                'is_active' => false,
            ]);
        }
    }
}
