<?php

namespace Tests\Feature\Order;

use App\Enums\UserRole;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_order_snapshots_but_not_modify_orders(): void
    {
        $this->withoutVite();
        $order = $this->makeOrder();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->get('/admin/orders')->assertOk()->assertSee($order->number)->assertSee('01012345678');
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Original Shoe')->assertSee('Original City')->assertSee('Main Street')->assertSee('Guest or removed account');
        $this->assertFalse(OrderResource::canCreate());
        $this->assertFalse(OrderResource::canEdit($order));
        $this->assertFalse(OrderResource::canDelete($order));
        $this->assertFalse(OrderResource::canDeleteAny());
        $this->get('/admin/orders/create')->assertNotFound();
        $this->get('/admin/orders/'.$order->id.'/edit')->assertNotFound();
    }

    public function test_order_table_searches_number_and_phone(): void
    {
        $first = $this->makeOrder();
        $second = $this->makeOrder('TOK-SECOND', '01099999999');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(ListOrders::class)->searchTable('01012345678')->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second]);
        Livewire::test(ListOrders::class)->searchTable('TOK-SECOND')->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$first]);
    }

    public function test_guest_and_regular_user_cannot_view_orders(): void
    {
        $order = $this->makeOrder();
        $this->get('/admin/orders')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/orders')->assertForbidden();
        $this->get('/admin/orders/'.$order->id)->assertForbidden();
    }

    public function test_date_filter_uses_cairo_day_boundaries(): void
    {
        $within = $this->makeOrder();
        $outside = $this->makeOrder('TOK-SECOND', '01099999999');
        $within->forceFill(['created_at' => '2026-12-01 22:30:00'])->save();
        $outside->forceFill(['created_at' => '2026-12-01 21:59:59'])->save();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(ListOrders::class)->filterTable('placed_at', ['from' => '2026-12-02', 'until' => '2026-12-02'])
            ->assertCanSeeTableRecords([$within])->assertCanNotSeeTableRecords([$outside]);
    }

    private function makeOrder(string $number = 'TOK-FIRST', string $phone = '01012345678'): Order
    {
        $governorate = Governorate::firstOrCreate(['code' => 'cairo'], ['name' => ['en' => 'Current Cairo']]);
        $city = $governorate->cities()->firstOrCreate(['code' => 'city'], ['name' => ['en' => 'Current City'], 'is_active' => true]);
        $category = Category::firstOrCreate(['slug' => 'shoes'], ['name' => ['en' => 'Shoes'], 'is_active' => true]);
        $brand = Brand::firstOrCreate(['slug' => 'brand'], ['name' => ['en' => 'Current Brand'], 'is_active' => true]);
        $guide = SizeGuide::firstOrCreate(['name' => 'Guide']);
        $size = $guide->entries()->firstOrCreate(['us' => '8']);
        $color = Color::firstOrCreate(['code' => 'black'], ['name' => ['en' => 'Current Black']]);
        $product = Product::firstOrCreate(['slug' => 'shoe'], ['name' => ['en' => 'Current Shoe'], 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 12000, 'is_active' => true]);
        $variant = $product->variants()->firstOrCreate(['sku' => 'shoe-8'], ['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'stock' => 5]);
        $order = Order::create(['number' => $number, 'checkout_key_hash' => hash('sha256', $number), 'payment_method' => 'cash_on_delivery', 'subtotal_piasters' => 10000, 'shipping_piasters' => 2000, 'total_piasters' => 12000]);
        $order->address()->create(['city_id' => $city->id, 'city_name' => ['en' => 'Original City'], 'governorate_name' => ['en' => 'Original Cairo'], 'contact_email' => 'guest@example.com', 'contact_phone' => $phone, 'recipient_name' => 'Ahmed', 'street_address' => 'Main Street']);
        $order->items()->create(['product_variant_id' => $variant->id, 'product_name' => ['en' => 'Original Shoe'], 'brand_name' => ['en' => 'Original Brand'], 'color_name' => ['en' => 'Original Black'], 'size_us' => '8', 'sku' => 'original-sku', 'quantity' => 1, 'unit_price_piasters' => 10000, 'line_total_piasters' => 10000]);

        return $order;
    }
}
