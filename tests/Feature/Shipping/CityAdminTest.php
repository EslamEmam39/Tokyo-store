<?php

namespace Tests\Feature\Shipping;

use App\Enums\UserRole;
use App\Filament\Resources\Cities\Pages\CreateCity;
use App\Filament\Resources\Cities\Pages\EditCity;
use App\Models\City;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CityAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_edit_a_translated_city(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        Livewire::test(CreateCity::class)->fillForm(['governorate_id' => $governorate->id, 'name_en' => 'Nasr City', 'name_ar' => 'مدينة نصر', 'is_active' => true])->call('create')->assertHasNoFormErrors();
        $city = City::firstOrFail();
        $this->assertSame($governorate->id, $city->governorate_id);
        $this->assertSame('nasr-city', $city->code);
        $this->assertSame('مدينة نصر', $city->getTranslation('name', 'ar'));

        Livewire::test(EditCity::class, ['record' => $city->id])->fillForm(['name_en' => 'Nasr City Updated', 'is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Nasr City Updated', $city->fresh()->getTranslation('name', 'en'));
        $this->assertSame('nasr-city', $city->fresh()->code);
        $this->assertFalse($city->fresh()->is_active);
    }

    public function test_codes_are_unique_per_governorate_and_invalid_input_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $governorate = Governorate::create(['code' => 'cairo', 'name' => ['en' => 'Cairo', 'ar' => 'القاهرة']]);
        $governorate->cities()->create(['code' => 'nasr-city', 'name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر']]);
        Livewire::test(CreateCity::class)->fillForm(['governorate_id' => $governorate->id, 'name_en' => 'Nasr City', 'name_ar' => 'مدينة نصر'])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('cities', ['governorate_id' => $governorate->id, 'code' => 'nasr-city-2']);
        $other = Governorate::create(['code' => 'giza', 'name' => ['en' => 'Giza', 'ar' => 'الجيزة']]);
        Livewire::test(CreateCity::class)->fillForm(['governorate_id' => $other->id, 'name_en' => 'Nasr City', 'name_ar' => 'مدينة نصر'])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('cities', ['governorate_id' => $other->id, 'code' => 'nasr-city']);
        Livewire::test(CreateCity::class)->fillForm(['governorate_id' => 99999, 'name_en' => 'City', 'name_ar' => 'مدينة'])->call('create')->assertHasFormErrors(['governorate_id']);
        Livewire::test(CreateCity::class)->fillForm(['governorate_id' => $governorate->id, 'name_en' => '!!!', 'name_ar' => 'مدينة'])->call('create')->assertHasFormErrors(['name_en']);
        $this->assertDatabaseCount('cities', 3);
    }

    public function test_non_admin_cannot_access_cities(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/cities')->assertForbidden();
    }
}
