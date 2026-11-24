<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Color;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_active_products_from_active_catalog_entries(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true, 'image' => 'categories/shoes.jpg']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000];
        Product::create($base + ['name' => ['en' => 'Visible'], 'slug' => 'visible', 'is_active' => true]);
        Product::create($base + ['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('categories.0.image_url', \Illuminate\Support\Facades\Storage::disk('public')->url('categories/shoes.jpg'))
            ->has('newArrivals', 1)
            ->where('newArrivals.0.name', 'Visible')
            ->where('newArrivals.0.price_piasters', 15000)
            ->where('newArrivals.0.image_url', null));
    }

    public function test_best_sellers_are_manually_selected_visible_and_limited(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000];
        for ($i = 1; $i <= 7; $i++) {
            Product::create($base + ['name' => ['en' => 'Shoe '.$i], 'slug' => 'shoe-'.$i, 'is_active' => true, 'is_best_seller' => true]);
        }
        Product::create($base + ['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false, 'is_best_seller' => true]);
        Product::create($base + ['name' => ['en' => 'Ordinary'], 'slug' => 'ordinary', 'is_active' => true]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('bestSellers', 6)
            ->where('bestSellers.0.name', 'Shoe 7')
            ->where('bestSellers.5.name', 'Shoe 2'));
    }

    public function test_home_returns_distinct_variant_colors_and_matching_images(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'Red'], 'code' => 'red', 'hex_code' => '#FF0000']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000, 'is_active' => true, 'is_best_seller' => true]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'RED-8', 'stock' => 1]);
        $product->images()->create(['path' => 'products/red.jpg', 'color_id' => $color->id]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('bestSellers.0.colors', 1)
            ->where('bestSellers.0.category', 'Shoes')
            ->where('bestSellers.0.colors.0.hex_code', '#FF0000')
            ->has('bestSellers.0.images', 1)
            ->where('bestSellers.0.images.0.color_id', $color->id)
            ->where('bestSellers.0.colors.0.name', 'Red')
            ->where('bestSellers.0.colors.0.image_url', \Illuminate\Support\Facades\Storage::disk('public')->url('products/red.jpg')));
    }

    public function test_category_page_only_shows_visible_products(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100];
        Product::create($base + ['name' => ['en' => 'Visible'], 'slug' => 'visible', 'is_active' => true]);
        Product::create($base + ['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);
        $this->get('/categories/shoes')->assertOk()->assertInertia(fn (Assert $page) => $page->component('products/Category')->has('products', 1)->where('products.0.name', 'Visible'));
        $brand->update(['is_active' => false]);
        $this->get('/categories/shoes')->assertInertia(fn (Assert $page) => $page->has('products', 0));
        $category->update(['is_active' => false]);
        $this->get('/categories/shoes')->assertNotFound();
    }
}
