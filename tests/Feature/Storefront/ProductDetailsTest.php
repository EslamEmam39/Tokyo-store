<?php

namespace Tests\Feature\Storefront;

use App\Http\Controllers\Storefront\ProductController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_details_include_color_size_stock_and_sanitized_description(): void
    {
        config(['inertia.testing.ensure_pages_exist' => false]);
        Route::get('/test-product/{slug}', [ProductController::class, 'show']);
        $category = Category::create(['name' => ['en' => 'Sneakers'], 'slug' => 'sneakers', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8', 'eu' => '41']);
        $color = Color::create(['name' => ['en' => 'Red'], 'code' => 'red', 'hex_code' => '#FF0000']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'description' => ['en' => '<p>Comfortable</p><script>alert(1)</script>'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000, 'is_active' => true]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'RED-8', 'stock' => 3]);
        $product->images()->create(['path' => 'products/red.jpg', 'color_id' => $color->id]);

        $this->get('/test-product/shoe')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('products/Show')
            ->where('product.description', '<p>Comfortable</p>')
            ->where('product.variants.0.color', 'Red')
            ->where('product.variants.0.us', '8')
            ->where('product.variants.0.stock', 3)
            ->where('product.size_guide.0.eu', '41')
            ->where('product.images.0.color_id', $color->id));

        $product->update(['is_active' => false]);
        $this->get('/test-product/shoe')->assertNotFound();
        $product->update(['is_active' => true]);
        $category->update(['is_active' => false]);
        $this->get('/test-product/shoe')->assertNotFound();
        $category->update(['is_active' => true]);
        $brand->update(['is_active' => false]);
        $this->get('/test-product/shoe')->assertNotFound();
    }
}
