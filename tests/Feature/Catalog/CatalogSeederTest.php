<?php

namespace Tests\Feature\Catalog;

use App\Models\Product;
use Database\Seeders\Catalog\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_is_repeatable_and_preserves_existing_stock(): void
    {
        $this->seed(CatalogSeeder::class);
        $product = Product::where('slug', 'sample-air-force')->firstOrFail();
        $variant = $product->variants()->where('sku', 'DEMO-AF-WHITE-8')->firstOrFail();
        $variant->update(['stock' => 9]);
        $this->seed(CatalogSeeder::class);

        $this->assertSame(8, Product::count());
        $this->assertSame(6, Product::where('is_best_seller', true)->where('is_active', true)->count());
        $this->assertSame(3, $product->sizeGuide->entries()->count());
        $this->assertSame(2, $product->variants()->count());
        $this->assertSame(9, $variant->fresh()->stock);
        $this->assertFalse($product->is_active);
    }
}
