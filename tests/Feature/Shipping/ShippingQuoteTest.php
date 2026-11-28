<?php

namespace Tests\Feature\Shipping;

use App\Models\Governorate;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Services\Shipping\ShippingQuoteService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ShippingQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_absent_disabled_and_unpriced_locations_are_not_available_even_above_the_threshold(): void
    {
        $location = Governorate::create(['code' => 'cairo', 'name' => ['ar' => 'القاهرة', 'en' => 'Cairo']]);
        $setting = new ShippingSetting(['free_shipping_threshold_piasters' => 300000]);
        $setting->id = 1;
        $setting->save();
        $service = app(ShippingQuoteService::class);
        $this->assertNull($service->priceFor($location->id, 500000));
        $rate = ShippingRate::create(['governorate_id' => $location->id, 'price_piasters' => 6000, 'is_active' => false]);
        $this->assertNull($service->priceFor($location->id, 500000));
        $rate->update(['is_active' => true, 'price_piasters' => null]);
        $this->assertNull($service->priceFor($location->id, 500000));
    }

    public function test_active_rate_and_free_shipping_threshold_are_calculated_in_piasters(): void
    {
        $location = Governorate::create(['code' => 'cairo', 'name' => ['ar' => 'القاهرة', 'en' => 'Cairo']]);
        ShippingRate::create(['governorate_id' => $location->id, 'price_piasters' => 6000, 'is_active' => true]);
        $service = app(ShippingQuoteService::class);
        $this->assertSame(6000, $service->priceFor($location->id, 500000));
        $setting = new ShippingSetting(['free_shipping_threshold_piasters' => 300000]);
        $setting->id = 1;
        $setting->save();
        $this->assertSame(6000, $service->priceFor($location->id, 299999));
        $this->assertSame(0, $service->priceFor($location->id, 300000));
        $setting->update(['free_shipping_threshold_piasters' => null]);
        $this->assertSame(6000, $service->priceFor($location->id, 500000));
    }

    public function test_subtotal_cannot_be_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(ShippingQuoteService::class)->priceFor(1, -1);
    }

    public function test_only_one_rate_can_be_assigned_to_a_governorate(): void
    {
        $location = Governorate::create(['code' => 'cairo', 'name' => ['ar' => 'القاهرة', 'en' => 'Cairo']]);
        ShippingRate::create(['governorate_id' => $location->id]);
        $this->expectException(QueryException::class);
        ShippingRate::create(['governorate_id' => $location->id]);
    }
}
