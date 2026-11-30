<?php

namespace Tests\Feature\Checkout;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutShippingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.testing.ensure_pages_exist' => false]);
        $this->withoutVite();
    }

    public function test_only_available_locations_are_shown_and_shipping_uses_session_cart(): void
    {
        $cairo = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        $city = $cairo->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر'], 'is_active' => true]);
        $cairo->cities()->create(['code' => 'disabled', 'name' => ['en' => 'Disabled'], 'is_active' => false]);
        ShippingRate::create(['governorate_id' => $cairo->id, 'price_piasters' => 6000, 'is_active' => true]);
        $unavailable = Governorate::create(['code' => 'giza', 'name' => ['en' => 'Giza']]);
        $unavailableCity = $unavailable->cities()->create(['code' => 'giza', 'name' => ['en' => 'Giza'], 'is_active' => true]);
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'Black'], 'code' => 'black']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        $variant = $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'black-8', 'stock' => 3]);
        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);

        $this->get('/checkout?city_id='.$city->id.'&subtotal=0')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('checkout/Index')->has('governorates', 1)->has('governorates.0.cities', 1)
            ->where('selectedCityId', $city->id)->where('subtotalPiasters', 20000)->where('shippingPiasters', 6000));
        $setting = new ShippingSetting(['free_shipping_threshold_piasters' => 20000]);
        $setting->id = 1;
        $setting->save();
        $this->get('/checkout?city_id='.$city->id)->assertInertia(fn (Assert $page) => $page->where('shippingPiasters', 0));
        $this->from('/checkout')->get('/checkout?city_id='.$unavailableCity->id)->assertSessionHasErrors('city_id');
        $this->from('/checkout')->get('/checkout?city_id=99999')->assertSessionHasErrors('city_id');
    }
}
