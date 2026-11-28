<?php

namespace Tests\Feature\Cart;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_validation_messages_follow_storefront_language(): void
    {
        $variant = $this->variant();
        $this->withSession(['storefront_locale' => 'ar'])->post('/cart/items', ['variant_id' => $variant, 'quantity' => 4])->assertSessionHasErrors(['quantity' => 'الكمية المطلوبة غير متاحة.']);
        $this->withSession(['storefront_locale' => 'ar'])->post('/cart/items', ['variant_id' => 999999, 'quantity' => 0])->assertSessionHasErrors(['quantity' => 'أدخل كمية بين 1 و100.', 'variant_id' => 'اختر لونًا ومقاسًا متاحين.']);
    }

    private function variant(): int
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'Black'], 'code' => 'black']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        return $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'black-8', 'stock' => 3])->id;
    }

    public function test_guest_adds_updates_and_removes_an_item_with_stock_validation(): void
    {
        $variant = $this->variant();
        $this->post('/cart/items', ['variant_id' => $variant, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post('/cart/items', ['variant_id' => $variant, 'quantity' => 2])->assertSessionHasErrors('quantity');
        $item = DB::table('cart_items')->first();
        $this->assertSame(2, $item->quantity);
        $this->patch('/cart/items/'.$item->id, ['quantity' => 3])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);
        $this->delete('/cart/items/'.$item->id)->assertRedirect();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_another_session_cannot_modify_or_delete_an_item(): void
    {
        $this->post('/cart/items', ['variant_id' => $this->variant(), 'quantity' => 1]);
        $item = DB::table('cart_items')->first();
        $this->flushSession();
        $this->patch('/cart/items/'.$item->id, ['quantity' => 2])->assertNotFound();
        $this->delete('/cart/items/'.$item->id)->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 1]);
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $variant = $this->variant();
        $this->post('/cart/items', ['variant_id' => $variant, 'quantity' => 2]);
        $user = User::factory()->create();
        $this->actingAs($user)->post('/cart/items', ['variant_id' => $variant, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant, 'quantity' => 3]);
    }

    public function test_unavailable_product_cannot_be_added(): void
    {
        $variant = $this->variant();
        Product::query()->update(['is_active' => false]);
        $this->post('/cart/items', ['variant_id' => $variant, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_shared_cart_is_isolated_and_empty_page_does_not_create_cart(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('cartItems', 0));
        $this->assertDatabaseCount('carts', 0);
        $this->post('/cart/items', ['variant_id' => $this->variant(), 'quantity' => 2]);
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->has('cartItems', 1)->where('cartItems.0.quantity', 2)->where('cartItems.0.brand', 'Nike'));
        $this->flushSession();
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->has('cartItems', 0));
    }
}
