<?php

namespace Database\Seeders\Catalog;

use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CategorySeeder::class, BrandSeeder::class, ColorSeeder::class, SizeGuideSeeder::class, SizeGuideEntrySeeder::class, ProductSeeder::class, ProductVariantSeeder::class, ProductImageSeeder::class]);
    }
}
