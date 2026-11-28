<?php

namespace Tests\Feature\Account;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_sign_in(): void
    {
        $this->get(route('account.show'))->assertRedirect(route('login'));
    }

    public function test_guest_account_gate_remembers_destination_for_sign_in(): void
    {
        $this->withoutVite();
        $this->get(route('account.access'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('account/AccessRequired'));
        $this->assertSame(route('account.show'), session('url.intended'));
    }

    public function test_profile_shows_only_the_current_users_data_and_visible_wishlist_count(): void
    {
        $this->withoutVite();
        $first = User::factory()->create(['name' => 'First User']);
        $second = User::factory()->create(['name' => 'Second User']);
        $category = Category::create(['slug' => 'shoes', 'name' => ['en' => 'Shoes'], 'is_active' => true]);
        $brand = Brand::create(['slug' => 'nike', 'name' => ['en' => 'Nike'], 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        $this->actingAs($first)->put('/wishlist/'.$product->id);

        $this->get(route('account.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('profile.name', 'First User')->where('profile.email', $first->email)
            ->where('profile.email_verified', true)->where('profile.wishlist_count', 1)
            ->where('profile.joined_at', $first->created_at->toDateString()));

        $this->actingAs($second)->get(route('account.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('profile.name', 'Second User')->where('profile.email', $second->email)->where('profile.wishlist_count', 0));
    }
}
