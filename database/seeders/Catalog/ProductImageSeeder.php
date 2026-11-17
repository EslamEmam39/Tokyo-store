<?php

namespace Database\Seeders\Catalog;

use Illuminate\Database\Seeder;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Sample images are not seeded because no licensed image assets are provided.');
    }
}
