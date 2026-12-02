<?php

namespace Tests\Feature\Checkout;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Color;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\SizeGuide;
use App\Services\Checkout\PlaceCashOrderService;
use App\Services\Checkout\ReviewSnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlaceCashOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_is_created_once_and_stock_is_reduced(): void
    {
        [$cart, $variant, $address, $snapshot] = $this->fixture();
        $service = app(PlaceCashOrderService::class);
        $contact = ['email' => 'guest@example.com', 'phone' => '01012345678'];
        $order = $service->place($cart, $contact, $address, $snapshot, 'checkout-test-key', null);
        $again = $service->place($cart, $contact, $address, $snapshot, 'checkout-test-key', null);
        $this->assertSame($order->id, $again->id);
        $this->assertSame(1, $variant->fresh()->stock);
        $this->assertSame(26000, $order->total_piasters);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('order_addresses', 1);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_changed_price_does_not_create_order_or_reduce_stock(): void
    {
        [$cart, $variant, $address, $snapshot] = $this->fixture();
        $variant->product->update(['price_piasters' => 15000]);
        try {
            app(PlaceCashOrderService::class)->place($cart, ['email' => 'guest@example.com', 'phone' => '01012345678'], $address, $snapshot, 'checkout-test-key', null);
            $this->fail('Expected changed price to be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 0);
            $this->assertSame(3, $variant->fresh()->stock);
            $this->assertDatabaseCount('cart_items', 1);
        }
    }

    public function test_same_key_on_another_cart_does_not_return_the_first_order(): void
    {
        [$cart, $variant, $address, $snapshot] = $this->fixture();
        $service = app(PlaceCashOrderService::class);
        $contact = ['email' => 'guest@example.com', 'phone' => '01012345678'];
        $service->place($cart, $contact, $address, $snapshot, 'checkout-test-key', null);
        $otherCart = Cart::create(['guest_token' => hash('sha256', 'another-guest')]);
        try {
            $service->place($otherCart, $contact, $address, $snapshot, 'checkout-test-key', null);
            $this->fail('Expected an empty cart to be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 1);
            $this->assertSame(1, $variant->fresh()->stock);
        }
    }

    public function test_insufficient_stock_after_review_does_not_create_an_order(): void
    {
        [$cart, $variant, $address, $snapshot] = $this->fixture();
        $variant->update(['stock' => 1]);
        try {
            app(PlaceCashOrderService::class)->place($cart, ['email' => 'guest@example.com', 'phone' => '01012345678'], $address, $snapshot, 'checkout-test-key', null);
            $this->fail('Expected insufficient stock to be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 0);
            $this->assertSame(1, $variant->fresh()->stock);
            $this->assertDatabaseCount('cart_items', 1);
        }
    }

    private function fixture(): array
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo']]);
        $city = $governorate->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr City'], 'is_active' => true]);
        ShippingRate::create(['governorate_id' => $governorate->id, 'price_piasters' => 6000, 'is_active' => true]);
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'Black'], 'code' => 'black']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        $variant = $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'black-8', 'stock' => 3]);
        $cart = Cart::create(['guest_token' => hash('sha256', 'guest')]);
        $item = $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $snapshot = app(ReviewSnapshotService::class)->snapshot([['id' => $item->id, 'quantity' => 2, 'price_piasters' => 10000, 'available' => true]], 6000);
        return [$cart, $variant, ['city_id' => $city->id, 'recipient_name' => 'Ahmed', 'street_address' => 'Main Street'], $snapshot];
    }
}
