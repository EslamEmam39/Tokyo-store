<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\SizeGuide;
use App\Models\StoreBenefit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_returns_only_active_store_benefits_in_order_and_locale(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100, 'is_active' => true]);
        StoreBenefit::create(['text' => ['en' => 'Returns', 'ar' => 'الإرجاع'], 'icon' => 'return', 'sort_order' => 2, 'is_active' => true]);
        StoreBenefit::create(['text' => ['en' => 'Shipping', 'ar' => 'الشحن'], 'icon' => 'shipping', 'sort_order' => 1, 'is_active' => true]);
        StoreBenefit::create(['text' => ['en' => 'Hidden', 'ar' => 'مخفي'], 'icon' => 'shield', 'sort_order' => 0, 'is_active' => false]);
        $this->get('/products/shoe')->assertInertia(fn (Assert $page) => $page->has('benefits', 2)->where('benefits.0.text', 'Shipping')->where('benefits.1.icon', 'return'));
        $this->withSession(['storefront_locale' => 'ar'])->get('/products/shoe')->assertInertia(fn (Assert $page) => $page->where('benefits.0.text', 'الشحن')->where('benefits.1.text', 'الإرجاع'));
    }

    public function test_related_products_are_visible_in_the_same_category_and_exclude_current_product(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $otherCategory = Category::create(['name' => ['en' => 'Other'], 'slug' => 'other', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $hiddenBrand = Brand::create(['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100, 'is_active' => true];
        $current = Product::create($base + ['name' => ['en' => 'Current'], 'slug' => 'current']);
        $related = Product::create($base + ['name' => ['en' => 'Related'], 'slug' => 'related']);
        ProductReview::create(['product_id' => $related->id, 'author' => 'Guest', 'rating' => 4, 'title' => 'Good', 'body' => 'Nice']);
        Product::create(array_merge($base, ['name' => ['en' => 'Invisible'], 'slug' => 'invisible', 'is_active' => false]));
        Product::create(array_merge($base, ['name' => ['en' => 'Hidden brand'], 'slug' => 'hidden-brand', 'brand_id' => $hiddenBrand->id]));
        Product::create(array_merge($base, ['name' => ['en' => 'Other category'], 'slug' => 'other-category', 'category_id' => $otherCategory->id]));

        $this->get('/products/current')->assertInertia(fn (Assert $page) => $page->has('related', 1)->where('related.0.id', $related->id)->where('related.0.reviews_count', 1)->where('related.0.reviews_avg_rating', 4)->where('related.0.is_limited_drop', false));
        $related->update(['is_active' => false]);
        $this->get('/products/'.$current->slug)->assertInertia(fn (Assert $page) => $page->has('related', 0));
    }

    public function test_product_details_include_color_size_stock_and_sanitized_description(): void
    {
        $category = Category::create(['name' => ['en' => 'Sneakers'], 'slug' => 'sneakers', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8', 'eu' => '41']);
        $color = Color::create(['name' => ['en' => 'Red'], 'code' => 'red', 'hex_code' => '#FF0000']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'description' => ['en' => '<p>Comfortable</p><script>alert(1)</script>'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000, 'is_active' => true]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'RED-8', 'stock' => 3]);
        $product->images()->create(['path' => 'products/red.jpg', 'color_id' => $color->id]);
        $product->update(['details' => ['en' => '<ul><li>Leather</li></ul><script>alert(1)</script>']]);

        $this->get('/products/shoe')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('products/Show')
            ->where('product.category_slug', 'sneakers')
            ->where('product.description', '<p>Comfortable</p>')
            ->where('product.details', '<ul><li>Leather</li></ul>')
            ->where('product.variants.0.color', 'Red')
            ->where('product.variants.0.us', '8')
            ->where('product.variants.0.stock', 3)
            ->where('product.size_guide.0.eu', '41')
            ->where('product.images.0.color_id', $color->id));

        $product->update(['is_active' => false]);
        $this->get('/products/shoe')->assertNotFound();
        $product->update(['is_active' => true]);
        $category->update(['is_active' => false]);
        $this->get('/products/shoe')->assertNotFound();
        $category->update(['is_active' => true]);
        $brand->update(['is_active' => false]);
        $this->get('/products/shoe')->assertNotFound();
    }
}
