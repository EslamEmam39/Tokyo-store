<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_arrivals_filter_uses_creation_time_and_excludes_old_products(): void
    {
        $this->travelTo(now()->startOfSecond());
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100, 'is_active' => true];
        $old = Product::create($base + ['name' => ['en' => 'Old'], 'slug' => 'old']);
        $old->forceFill(['created_at' => now()->subDays(30)])->save();
        Product::create($base + ['name' => ['en' => 'New'], 'slug' => 'new']);
        $this->get('/products?new_arrivals=1&category=shoes')->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', 'New')->where('filters.new_arrivals', '1'));
    }

    public function test_catalog_filters_visible_products_and_sorts_prices(): void
    {
        config(['inertia.testing.ensure_pages_exist' => false]);
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id];
        Product::create($base + ['name' => ['en' => 'Runner'], 'slug' => 'runner', 'price_piasters' => 20000, 'is_active' => true]);
        Product::create($base + ['name' => ['en' => 'Court'], 'slug' => 'court', 'price_piasters' => 10000, 'is_active' => true]);
        Product::create($base + ['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'price_piasters' => 5000, 'is_active' => false]);
        $this->get('/products?category=shoes&sort=price_low')->assertOk()->assertInertia(fn (Assert $page) => $page->component('products/Index')->has('products.data', 2)->where('products.data.0.name', 'Court'));
        $this->get('/products?search=Runner')->assertOk()->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', 'Runner'));
        $this->get('/products?in_stock=1')->assertOk()->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
    }
}
