<?php

namespace Database\Seeders\Catalog;

use App\Models\SizeGuide;
use Illuminate\Database\Seeder;

class SizeGuideSeeder extends Seeder
{
    public function run(): void
    {
        SizeGuide::firstOrCreate(['name' => 'Sample shoe size guide']);
    }
}
