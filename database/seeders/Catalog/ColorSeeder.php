<?php

namespace Database\Seeders\Catalog;

use App\Models\Color;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['white', 'White', 'أبيض'], ['black', 'Black', 'أسود'], ['red', 'Red', 'أحمر']] as [$code, $en, $ar]) {
            Color::firstOrCreate(['code' => $code], ['name' => ['en' => $en, 'ar' => $ar]]);
        }
    }
}
