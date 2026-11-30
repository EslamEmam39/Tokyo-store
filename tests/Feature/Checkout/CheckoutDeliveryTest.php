<?php

namespace Tests\Feature\Checkout;

use App\Models\Governorate;
use App\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_standard_delivery_uses_current_rate_and_requires_valid_address(): void
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo']]);
        $city = $governorate->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr City'], 'is_active' => true]);
        $rate = ShippingRate::create(['governorate_id' => $governorate->id, 'price_piasters' => 6000, 'min_days' => 2, 'max_days' => 4, 'is_active' => true]);
        $this->post('/checkout/delivery', ['method' => 'standard'])->assertRedirect(route('checkout.show'))->assertSessionMissing('checkout.delivery');
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678']);
        $this->post('/checkout/shipping-address', ['recipient_name' => 'Ahmed', 'street_address' => 'Main Street', 'governorate_id' => $governorate->id, 'city_id' => $city->id]);
        $this->get('/checkout?step=payment')->assertInertia(fn (Assert $page) => $page->where('step', 'delivery'));
        $this->get('/checkout?step=delivery')->assertInertia(fn (Assert $page) => $page->where('deliveryOption.code', 'standard')->where('deliveryOption.price_piasters', 6000)->where('deliveryOption.min_days', 2)->where('deliveryOption.max_days', 4)->where('shippingPiasters', 6000));
        $this->from('/checkout?step=delivery')->post('/checkout/delivery', ['method' => 'express'])->assertSessionHasErrors('method');
        $this->post('/checkout/delivery', ['method' => 'standard'])->assertSessionHasNoErrors()->assertSessionHas('checkout.delivery.city_id', $city->id);
        $this->get('/checkout?step=payment')->assertInertia(fn (Assert $page) => $page->where('step', 'payment'));
        $rate->update(['is_active' => false]);
        $this->post('/checkout/delivery', ['method' => 'standard'])->assertSessionHasErrors('city_id')->assertSessionMissing('checkout.delivery');
    }
}
