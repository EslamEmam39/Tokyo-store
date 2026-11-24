<?php

namespace Database\Seeders\Catalog;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['sneakers', 'Sneakers', 'أحذية رياضية'],
            ['running', 'Running', 'أحذية الجري'],
            ['casual', 'Casual', 'أحذية كاجوال'],
            ['basketball', 'Basketball', 'أحذية كرة السلة'],
            ['football', 'Football', 'أحذية كرة القدم'],
            ['slides', 'Slides', 'شباشب'],
            ['accessories', 'Accessories', 'إكسسوارات'],
        ] as [$slug, $en, $ar]) {
            Category::firstOrCreate(['slug' => $slug], ['name' => ['en' => $en, 'ar' => $ar], 'is_active' => true]);
        }
    }
}
