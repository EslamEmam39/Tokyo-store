<?php

namespace Tests\Feature\Checkout;

use App\Models\Governorate;
use App\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_valid_address_is_saved_for_current_session_after_contact(): void
    {
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo']]);
        $city = $governorate->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr City'], 'is_active' => true]);
        ShippingRate::create(['governorate_id' => $governorate->id, 'price_piasters' => 6000, 'is_active' => true]);
        $input = ['recipient_name' => 'Ahmed Ali', 'street_address' => 'Main Street', 'governorate_id' => $governorate->id, 'city_id' => $city->id, 'apartment' => '2'];
        $this->post('/checkout/shipping-address', $input)->assertRedirect(route('checkout.show'))->assertSessionMissing('checkout.address');
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678']);
        $this->get('/checkout?step=delivery')->assertInertia(fn (Assert $page) => $page->where('step', 'shipping'));
        $this->post('/checkout/shipping-address', $input)->assertSessionHasNoErrors()->assertSessionHas('checkout.address.city_id', $city->id);
        $this->get('/checkout?step=delivery')->assertInertia(fn (Assert $page) => $page->where('step', 'delivery'));
        $this->get('/checkout?step=shipping')->assertInertia(fn (Assert $page) => $page->where('shippingAddress.recipient_name', 'Ahmed Ali')->where('shippingAddress.city_id', $city->id)->where('shippingAddress.apartment', '2')->missing('shippingAddress.governorate_id'));
    }

    public function test_unavailable_or_mismatched_city_and_missing_fields_are_rejected(): void
    {
        $cairo = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo']]);
        $giza = Governorate::create(['code' => 'giza', 'name' => ['en' => 'Giza']]);
        $city = $cairo->cities()->create(['code' => 'nasr', 'name' => ['en' => 'Nasr City'], 'is_active' => true]);
        ShippingRate::create(['governorate_id' => $cairo->id, 'price_piasters' => 6000, 'is_active' => false]);
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678']);
        $input = ['recipient_name' => 'Ahmed', 'street_address' => 'Main Street', 'governorate_id' => $cairo->id, 'city_id' => $city->id];
        $this->from('/checkout')->post('/checkout/shipping-address', $input)->assertSessionHasErrors('city_id');
        $this->from('/checkout')->post('/checkout/shipping-address', [...$input, 'governorate_id' => $giza->id])->assertSessionHasErrors('city_id');
        $city->update(['is_active' => false]);
        $this->from('/checkout')->post('/checkout/shipping-address', $input)->assertSessionHasErrors('city_id');
        $this->from('/checkout')->post('/checkout/shipping-address', [])->assertSessionHasErrors(['recipient_name', 'street_address', 'governorate_id', 'city_id']);
        $this->assertNull(session('checkout.address'));
    }
}
