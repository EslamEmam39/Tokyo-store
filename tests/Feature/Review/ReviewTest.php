<?php

namespace Tests\Feature\Review;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_errors_follow_the_selected_language(): void
    {
        $product = $this->product();
        $this->withSession(['storefront_locale' => 'ar'])->post('/products/'.$product->id.'/reviews', ['rating' => 6])->assertSessionHasErrors(['author' => 'أدخل اسمًا لا يزيد عن 100 حرف.', 'rating' => 'اختر تقييمًا من 1 إلى 5.', 'title' => 'أدخل عنوانًا لا يزيد عن 150 حرفًا.', 'body' => 'أدخل تقييمًا لا يزيد عن 2000 حرف.']);
    }

    private function product(): Product
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Brand'], 'slug' => 'brand', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        return Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100, 'is_active' => true]);
    }

    public function test_guest_and_user_can_review_and_votes_are_unique_per_session(): void
    {
        $product = $this->product();
        $review = ['author' => 'Guest', 'rating' => 5, 'title' => 'Nice', 'body' => 'Good shoes'];
        $this->post('/products/'.$product->id.'/reviews', $review)->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create())->post('/products/'.$product->id.'/reviews', $review)->assertSessionHasNoErrors();
        $this->post('/reviews/1/helpful')->assertRedirect();
        $this->post('/reviews/1/helpful')->assertRedirect();
        $this->assertDatabaseCount('product_review_votes', 1);
        $this->get('/products/shoe')->assertInertia(fn (Assert $page) => $page->where('reviews.count', 2)->where('reviews.average', 5)->where('reviews.items.1.helpful', 1)->where('reviews.items.0.verified', false));
    }

    public function test_invalid_review_and_hidden_product_are_rejected(): void
    {
        $product = $this->product();
        $this->post('/products/'.$product->id.'/reviews', ['rating' => 6])->assertSessionHasErrors(['author', 'rating', 'title', 'body']);
        $product->update(['is_active' => false]);
        $this->post('/products/'.$product->id.'/reviews', ['author' => 'A', 'rating' => 3, 'title' => 'Fine', 'body' => 'Fine'])->assertNotFound();
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_product_cards_show_current_review_aggregates_across_storefront(): void
    {
        $product = $this->product();
        $product->update(['is_best_seller' => true]);
        $this->put('/wishlist/'.$product->id);

        $paths = [
            '/' => ['newArrivals.0', 'bestSellers.0'],
            '/products' => ['products.data.0'],
            '/categories/shoes' => ['products.0'],
            '/wishlist' => ['products.0'],
        ];

        foreach ($paths as $url => $props) {
            $this->get($url)->assertInertia(function (Assert $page) use ($props) {
                foreach ($props as $prop) {
                    $page->where($prop.'.reviews_count', 0)->where($prop.'.reviews_avg_rating', null);
                }
            });
        }

        $first = ProductReview::create(['product_id' => $product->id, 'author' => 'A', 'rating' => 5, 'title' => 'Great', 'body' => 'Great']);
        ProductReview::create(['product_id' => $product->id, 'author' => 'B', 'rating' => 4, 'title' => 'Good', 'body' => 'Good']);

        foreach ($paths as $url => $props) {
            $this->get($url)->assertInertia(function (Assert $page) use ($props) {
                foreach ($props as $prop) {
                    $page->where($prop.'.reviews_count', 2)->where($prop.'.reviews_avg_rating', 4.5);
                }
            });
        }

        $first->delete();
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('products.data.0.reviews_count', 1)->where('products.data.0.reviews_avg_rating', 4));
    }
}
