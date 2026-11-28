<?php

namespace Tests\Feature\Shipping;

use App\Enums\UserRole;
use App\Filament\Resources\Governorates\Pages\CreateGovernorate;
use App\Filament\Resources\ShippingRates\Pages\CreateShippingRate;
use App\Filament\Resources\ShippingRates\Pages\EditShippingRate;
use App\Filament\Resources\ShippingSettings\Pages\CreateShippingSetting;
use App\Filament\Resources\ShippingSettings\Pages\EditShippingSetting;
use App\Filament\Resources\ShippingSettings\ShippingSettingResource;
use App\Models\Governorate;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_governorate_and_manage_its_shipping_price(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateGovernorate::class)->fillForm(['code' => 'cairo', 'name_en' => 'Cairo', 'name_ar' => 'القاهرة'])->call('create')->assertHasNoFormErrors();
        $location = Governorate::firstOrFail();
        $this->assertSame('القاهرة', $location->getTranslation('name', 'ar'));

        Livewire::test(CreateShippingRate::class)->fillForm(['governorate_id' => $location->id, 'price_piasters' => '60.50', 'min_days' => 2, 'max_days' => 4, 'is_active' => true])->call('create')->assertHasNoFormErrors();
        $rate = ShippingRate::firstOrFail();
        $this->assertSame(6050, $rate->price_piasters);
        Livewire::test(EditShippingRate::class, ['record' => $rate->id])->fillForm(['price_piasters' => '75.25', 'is_active' => true])->call('save')->assertHasNoFormErrors();
        $this->assertSame(7525, $rate->fresh()->price_piasters);
    }

    public function test_active_rate_requires_a_price_and_days_must_be_ordered(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $location = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        Livewire::test(CreateShippingRate::class)->fillForm(['governorate_id' => $location->id, 'is_active' => true, 'price_piasters' => null, 'min_days' => 4, 'max_days' => 2])->call('create')->assertHasFormErrors(['price_piasters', 'max_days']);
        $this->assertDatabaseCount('shipping_rates', 0);
    }

    public function test_negative_prices_and_subcent_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $location = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        Livewire::test(CreateShippingRate::class)->fillForm(['governorate_id' => $location->id, 'is_active' => true, 'price_piasters' => '-1'])->call('create')->assertHasFormErrors(['price_piasters']);
        Livewire::test(CreateShippingRate::class)->fillForm(['governorate_id' => $location->id, 'is_active' => true, 'price_piasters' => '1.001'])->call('create')->assertHasFormErrors(['price_piasters']);
        $this->assertDatabaseCount('shipping_rates', 0);
    }

    public function test_admin_can_set_and_disable_the_free_shipping_threshold(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateShippingSetting::class)->fillForm(['free_shipping_threshold_piasters' => '3000.25'])->call('create')->assertHasNoFormErrors();
        $this->assertSame(300025, ShippingSetting::findOrFail(1)->free_shipping_threshold_piasters);
        $this->assertFalse(ShippingSettingResource::canCreate());
        Livewire::test(EditShippingSetting::class, ['record' => 1])->fillForm(['free_shipping_threshold_piasters' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull(ShippingSetting::findOrFail(1)->free_shipping_threshold_piasters);
    }

    public function test_non_admin_cannot_access_shipping_management(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/shipping-rates')->assertForbidden();
        $this->get('/admin/governorates')->assertForbidden();
        $this->get('/admin/shipping-settings')->assertForbidden();
    }
}
