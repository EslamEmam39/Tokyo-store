<?php

namespace Tests\Feature\Wishlist;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    private function product(bool $active = true): Product
    {
        $category = Category::firstOrCreate(['slug' => 'shoes'], ['name' => ['en' => 'Shoes'], 'is_active' => true]);
        $brand = Brand::firstOrCreate(['slug' => 'nike'], ['name' => ['en' => 'Nike'], 'is_active' => true]);
        $guide = SizeGuide::firstOrCreate(['name' => 'Men']);
        return Product::create(['name' => ['en' => 'Shoe '.Product::count()], 'slug' => 'shoe-'.Product::count(), 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => $active]);
    }

    public function test_guest_can_add_once_remove_and_isolated_from_other_sessions(): void
    {
        $product = $this->product();
        $this->put('/wishlist/'.$product->id)->assertRedirect();
        $this->put('/wishlist/'.$product->id)->assertRedirect();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('wishlistIds', 1)->where('wishlistIds.0', $product->id));
        $this->delete('/wishlist/'.$product->id)->assertRedirect();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('wishlistIds', 0));
        $this->put('/wishlist/'.$product->id);
        $this->flushSession();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('wishlistIds', 0));
    }

    public function test_guest_items_merge_into_account_without_duplicates(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $this->actingAs($user)->put('/wishlist/'.$product->id);
        auth()->logout();
        $this->put('/wishlist/'.$product->id);
        $this->actingAs($user)->get('/')->assertInertia(fn (Assert $page) => $page->has('wishlistIds', 1));
        $this->assertDatabaseCount('wishlist_items', 1);
        $this->assertDatabaseHas('wishlist_items', ['user_id' => $user->id, 'product_id' => $product->id]);
    }

    public function test_users_cannot_remove_another_users_item_and_hidden_products_are_not_shown(): void
    {
        $product = $this->product();
        $hidden = $this->product(false);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->actingAs($first)->put('/wishlist/'.$product->id);
        $this->actingAs($second)->delete('/wishlist/'.$product->id);
        $this->assertDatabaseHas('wishlist_items', ['user_id' => $first->id, 'product_id' => $product->id]);
        $this->put('/wishlist/'.$hidden->id)->assertNotFound();
        $product->update(['is_active' => false]);
        $this->actingAs($first)->get('/')->assertInertia(fn (Assert $page) => $page->has('wishlistIds', 0));
    }

    public function test_wishlist_page_returns_saved_products_and_ignores_hidden_items(): void
    {
        $first = $this->product();
        $second = $this->product();
        $this->put('/wishlist/'.$first->id);
        $this->put('/wishlist/'.$second->id);
        $second->update(['is_active' => false]);
        $this->get('/wishlist')->assertOk()->assertInertia(fn (Assert $page) => $page->component('wishlist/Index')->has('products', 1)->where('products.0.id', $first->id)->has('products.0.variants'));
    }
}
