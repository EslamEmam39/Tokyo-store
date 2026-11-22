<?php

namespace Database\Seeders\Catalog;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductVariantSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['sample-air-force', 'white', '8', 'DEMO-AF-WHITE-8', 3], ['sample-air-force', 'red', '8.5', 'DEMO-AF-RED-85', 2], ['sample-ultraboost', 'black', '9.5', 'DEMO-UB-BLACK-95', 4]] as [$slug, $color, $us, $sku, $stock]) {
            if (ProductVariant::where('sku', $sku)->exists()) {
                continue;
            }

            $product = Product::where('slug', $slug)->firstOrFail();
            $entry = $product->sizeGuide->entries()->where('us', $us)->firstOrFail();
            $product->variants()->firstOrCreate([
                'color_id' => Color::where('code', $color)->firstOrFail()->id,
                'size_guide_entry_id' => $entry->id,
            ], ['size_guide_id' => $product->size_guide_id, 'sku' => $sku, 'stock' => $stock]);
        }
    }
}
