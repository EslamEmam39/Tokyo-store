<?php

namespace Tests\Feature\Order;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'number' => 'TEST-1', 'checkout_key_hash' => hash('sha256', 'checkout-1'),
            'payment_method' => 'cod', 'subtotal_piasters' => 10000,
            'shipping_piasters' => 1000, 'total_piasters' => 11000,
        ], $attributes));
    }

    public function test_order_address_keeps_snapshots_and_order_survives_user_deletion(): void
    {
        $user = User::factory()->create();
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        $city = $governorate->cities()->create(['code' => 'nasr-city', 'name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر'], 'is_active' => true]);
        $order = $this->order(['user_id' => $user->id]);
        $order->address()->create(['city_id' => $city->id, 'city_name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر'], 'governorate_name' => ['en' => 'Cairo', 'ar' => 'القاهرة'], 'contact_email' => 'customer@example.com', 'contact_phone' => '01000000000', 'recipient_name' => 'Customer', 'street_address' => 'Example street']);
        $user->delete();
        $city->setTranslation('name', 'en', 'Updated city')->save();
        $governorate->setTranslation('name', 'en', 'Updated governorate')->save();
        $order->refresh();

        $this->assertNull($order->user_id);
        $this->assertSame('Cairo', $order->address->governorate_name['en']);
        $this->assertSame('Nasr City', $order->address->city_name['en']);
        $this->assertSame($governorate->id, $order->address->city->governorate_id);
        $this->assertSame(11000, $order->total_piasters);
        $this->assertArrayNotHasKey('checkout_key_hash', $order->toArray());
        $this->assertArrayNotHasKey('guest_access_token_hash', $order->toArray());
    }

    public function test_city_with_an_order_address_cannot_be_deleted(): void
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        $city = $governorate->cities()->create(['code' => 'nasr-city', 'name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر']]);
        $this->order()->address()->create(['city_id' => $city->id, 'city_name' => ['en' => 'Nasr City'], 'governorate_name' => ['en' => 'Cairo'], 'contact_email' => 'customer@example.com', 'contact_phone' => '01000000000', 'recipient_name' => 'Customer', 'street_address' => 'Example street']);
        $this->expectException(QueryException::class);
        $city->delete();
    }

    public function test_an_order_cannot_have_two_shipping_addresses(): void
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        $city = $governorate->cities()->create(['code' => 'nasr-city', 'name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر']]);
        $order = $this->order();
        $address = ['city_id' => $city->id, 'city_name' => ['en' => 'Nasr City'], 'governorate_name' => ['en' => 'Cairo'], 'contact_email' => 'customer@example.com', 'contact_phone' => '01000000000', 'recipient_name' => 'Customer', 'street_address' => 'Example street'];
        $order->address()->create($address);
        $this->expectException(QueryException::class);
        $order->address()->create($address);
    }

    public function test_order_item_snapshots_are_independent_and_restrict_variant_deletion(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Brand'], 'slug' => 'brand', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'Black'], 'code' => 'black']);
        $product = Product::create(['name' => ['en' => 'Original'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        $variant = $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'black-8', 'stock' => 3]);
        $item = $this->order()->items()->create(['product_variant_id' => $variant->id, 'product_name' => ['en' => 'Original'], 'brand_name' => ['en' => 'Brand'], 'color_name' => ['en' => 'Black'], 'size_us' => '8', 'sku' => 'black-8', 'quantity' => 1, 'unit_price_piasters' => 10000, 'line_total_piasters' => 10000]);
        $product->setTranslation('name', 'en', 'Changed')->save();
        $this->assertSame('Original', $item->fresh()->product_name['en']);
        $this->expectException(QueryException::class);
        $variant->delete();
    }

    public function test_checkout_key_cannot_be_used_for_two_orders(): void
    {
        $this->order();
        $this->expectException(QueryException::class);
        $this->order(['number' => 'TEST-2']);
    }
}
