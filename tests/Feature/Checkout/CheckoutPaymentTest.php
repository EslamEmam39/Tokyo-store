<?php

namespace Tests\Feature\Checkout;

use App\Models\Governorate;
use App\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_cash_on_delivery_requires_prior_steps_and_does_not_create_an_order(): void
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo']]);
        $city = $governorate->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr City'], 'is_active' => true]);
        $rate = ShippingRate::create(['governorate_id' => $governorate->id, 'price_piasters' => 6000, 'is_active' => true]);
        $this->post('/checkout/payment', ['method' => 'cash_on_delivery'])->assertRedirect(route('checkout.show'))->assertSessionMissing('checkout.payment');
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678']);
        $this->post('/checkout/shipping-address', ['recipient_name' => 'Ahmed', 'street_address' => 'Main Street', 'governorate_id' => $governorate->id, 'city_id' => $city->id]);
        $this->post('/checkout/payment', ['method' => 'cash_on_delivery'])->assertRedirect(route('checkout.show', ['step' => 'delivery']))->assertSessionMissing('checkout.payment');
        $this->post('/checkout/delivery', ['method' => 'standard']);
        $this->get('/checkout?step=review')->assertInertia(fn (Assert $page) => $page->where('step', 'payment'));
        $this->from('/checkout?step=payment')->post('/checkout/payment', ['method' => 'paymob'])->assertSessionHasErrors('method');
        $this->post('/checkout/payment', ['method' => 'cash_on_delivery'])->assertRedirect(route('checkout.show', ['step' => 'review']))->assertSessionHasNoErrors()->assertSessionHas('checkout.payment.method', 'cash_on_delivery');
        $this->get('/checkout?step=review')->assertInertia(fn (Assert $page) => $page->where('step', 'review'));
        $this->assertSame(6000, session('checkout.review.snapshot.shipping_piasters'));
        $this->assertSame($city->id, session('checkout.review.city_id'));
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678'])->assertSessionMissing('checkout.review');
        $this->assertDatabaseCount('orders', 0);
        $rate->update(['is_active' => false]);
        $this->post('/checkout/payment', ['method' => 'cash_on_delivery'])->assertSessionHasErrors('city_id')->assertSessionMissing('checkout.payment');
    }
}
