<?php

namespace Tests\Feature\Review;

use App\Enums\UserRole;
use App\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_regular_user_cannot_access_reviews(): void
    {
        $this->get('/admin/product-reviews')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/product-reviews')->assertForbidden();
    }

    public function test_admin_can_view_and_delete_a_review_and_its_votes(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Brand'], 'slug' => 'brand']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100]);
        $review = ProductReview::create(['product_id' => $product->id, 'author' => 'Guest', 'rating' => 4, 'title' => 'Good', 'body' => 'Comfortable']);
        $review->votes()->create(['voter_key' => str_repeat('a', 64)]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/product-reviews')->assertOk()->assertSee('Guest')->assertSee('Good');
        Livewire::test(ListProductReviews::class)->callTableAction('delete', $review)->assertHasNoErrors();
        $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
        $this->assertDatabaseCount('product_review_votes', 0);
    }
}
