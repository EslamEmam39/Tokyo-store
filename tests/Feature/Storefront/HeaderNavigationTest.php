<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HeaderNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_only_shares_active_categories_and_brands(): void
    {
        Category::create(['name' => ['en' => 'Men'], 'slug' => 'men', 'is_active' => true]);
        Category::create(['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);
        Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        Brand::create(['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->has('navigation.categories', 1)->where('navigation.categories.0.slug', 'men')->has('navigation.brands', 1)->where('navigation.brands.0.slug', 'nike'));
    }

    public function test_sale_filter_shows_only_visible_discounted_products_and_combines_with_search(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true];
        Product::create($base + ['name' => ['en' => 'Discounted shoe'], 'slug' => 'discounted', 'original_price_piasters' => 15000]);
        Product::create($base + ['name' => ['en' => 'Regular shoe'], 'slug' => 'regular', 'original_price_piasters' => 10000]);
        Product::create($base + ['name' => ['en' => 'Other'], 'slug' => 'other', 'original_price_piasters' => 15000]);

        $this->get('/products?sale=1&search=shoe')->assertOk()->assertInertia(fn (Assert $page) => $page->where('products.total', 1)->where('products.data.0.slug', 'discounted')->where('filters.sale', '1'));
        $this->get('/products?sale=invalid')->assertSessionHasErrors('sale');
    }

    public function test_best_sellers_filter_excludes_hidden_products_and_paginates(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $hiddenBrand = Brand::create(['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000];
        for ($i = 0; $i < 13; $i++) {
            Product::create($base + ['name' => ['en' => 'Shoe '.$i], 'slug' => 'shoe-'.$i, 'is_active' => true, 'is_best_seller' => true]);
        }
        Product::create(array_merge($base, ['brand_id' => $hiddenBrand->id, 'name' => ['en' => 'Hidden brand'], 'slug' => 'hidden-brand', 'is_active' => true, 'is_best_seller' => true]));
        Product::create($base + ['name' => ['en' => 'Hidden product'], 'slug' => 'hidden-product', 'is_active' => false, 'is_best_seller' => true]);
        Product::create($base + ['name' => ['en' => 'Regular'], 'slug' => 'regular', 'is_active' => true, 'is_best_seller' => false]);

        $this->get('/products?best_sellers=1')->assertOk()->assertInertia(fn (Assert $page) => $page->where('products.total', 13)->has('products.data', 12)->where('filters.best_sellers', '1'));
        $this->get('/products?best_sellers=1&page=2')->assertOk()->assertInertia(fn (Assert $page) => $page->where('products.total', 13)->has('products.data', 1));
        $this->get('/products?best_sellers=invalid')->assertSessionHasErrors('best_sellers');
    }
}
