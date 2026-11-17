<?php

namespace Database\Seeders\Catalog;

use App\Models\SizeGuide;
use Illuminate\Database\Seeder;

class SizeGuideEntrySeeder extends Seeder
{
    public function run(): void
    {
        $guide = SizeGuide::where('name', 'Sample shoe size guide')->firstOrFail();
        foreach ([['8', '7', '41', '26.0'], ['8.5', '7.5', '42', '26.5'], ['9.5', '8.5', '43', '27.5']] as [$us, $uk, $eu, $cm]) {
            $guide->entries()->firstOrCreate(['us' => $us], ['uk' => $uk, 'eu' => $eu, 'cm' => $cm]);
        }
    }
}
