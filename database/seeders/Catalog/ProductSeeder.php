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

        foreach ([
            ['demo-best-nike-court', 'Nike Court (Demo)', 'نايكي كورت (تجريبي)', 'nike', 'sneakers', 420000],
            ['demo-best-nike-runner', 'Nike Runner (Demo)', 'نايكي رنر (تجريبي)', 'nike', 'running', 490000],
            ['demo-best-adidas-court', 'Adidas Court (Demo)', 'أديداس كورت (تجريبي)', 'adidas', 'sneakers', 380000],
            ['demo-best-adidas-runner', 'Adidas Runner (Demo)', 'أديداس رنر (تجريبي)', 'adidas', 'running', 520000],
            ['demo-best-nike-street', 'Nike Street (Demo)', 'نايكي ستريت (تجريبي)', 'nike', 'sneakers', 460000],
            ['demo-best-adidas-street', 'Adidas Street (Demo)', 'أديداس ستريت (تجريبي)', 'adidas', 'sneakers', 410000],
        ] as [$slug, $en, $ar, $brand, $category, $price]) {
            Product::firstOrCreate(['slug' => $slug], [
                'name' => ['en' => $en, 'ar' => $ar],
                'description' => ['en' => 'Demo product for local testing.', 'ar' => 'منتج تجريبي للاختبار المحلي.'],
                'brand_id' => Brand::where('slug', $brand)->firstOrFail()->id,
                'category_id' => Category::where('slug', $category)->firstOrFail()->id,
                'size_guide_id' => $guide->id,
                'price_piasters' => $price,
                'is_active' => true,
                'is_best_seller' => true,
            ]);
        }
    }
}
