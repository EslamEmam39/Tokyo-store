<?php

namespace Tests\Feature\Checkout;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderConfirmationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['inertia.testing.ensure_pages_exist' => false]);
    }

    public function test_guest_can_confirm_once_and_only_the_same_session_can_see_success(): void
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo']]);
        $city = $governorate->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr'], 'is_active' => true]);
        ShippingRate::create(['governorate_id' => $governorate->id, 'price_piasters' => 6000, 'is_active' => true]);
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'Black'], 'code' => 'black']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        $variant = $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'black-8', 'stock' => 3]);
        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678']);
        $this->post('/checkout/shipping-address', ['recipient_name' => 'Ahmed', 'street_address' => 'Main Street', 'governorate_id' => $governorate->id, 'city_id' => $city->id]);
        $this->post('/checkout/delivery', ['method' => 'standard']);
        $this->post('/checkout/payment', ['method' => 'cash_on_delivery']);
        $this->get('/checkout?step=review');
        $token = session('checkout.review.token');
        $this->from('/checkout?step=review')->post('/checkout/confirm', ['confirmation_token' => str_repeat('x', 64)])->assertSessionHasErrors('checkout');
        $product->update(['price_piasters' => 15000]);
        $this->from('/checkout?step=review')->post('/checkout/confirm', ['confirmation_token' => $token])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $variant->fresh()->stock);
        $product->update(['price_piasters' => 10000]);
        $this->get('/checkout?step=review');
        $token = session('checkout.review.token');
        $response = $this->post('/checkout/confirm', ['confirmation_token' => $token]);
        $id = session('checkout.confirmed_order.id');
        $response->assertRedirect(route('checkout.success', $id));
        $this->post('/checkout/confirm', ['confirmation_token' => $token])->assertRedirect(route('checkout.success', $id));
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $variant->fresh()->stock);
        $this->get(route('checkout.success', $id))->assertOk();
        $this->flushSession();
        $this->get(route('checkout.success', $id))->assertNotFound();
    }
}
