<?php

namespace Tests\Feature\StoreSettings;

use App\Enums\UserRole;
use App\Filament\Pages\StoreTheme;
use App\Models\StoreSettings\StoreSetting;
use App\Services\StoreSettings\StoreThemeService;
use App\Models\User;
use Database\Seeders\StoreSettings\StoreSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StoreThemeAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_a_scheduled_theme(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(StoreTheme::class)->fillForm([
            'active_theme' => 'black-friday',
            'theme_starts_at' => '2027-11-01 12:00:00',
            'theme_ends_at' => '2027-11-30 12:00:00',
            'theme_promo_text' => 'Friday offer',
            'theme_promo_code' => 'FRIDAY',
        ])->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('store_settings', ['id' => 1, 'active_theme' => 'black-friday', 'theme_promo_code' => 'FRIDAY']);
    }

    public function test_invalid_theme_and_inverted_dates_are_rejected(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(StoreTheme::class)->fillForm([
            'active_theme' => 'unknown',
            'theme_starts_at' => '2027-11-30 12:00:00',
            'theme_ends_at' => '2027-11-01 12:00:00',
        ])->call('save')->assertHasFormErrors(['active_theme', 'theme_ends_at']);

        $this->assertDatabaseHas('store_settings', ['id' => 1, 'active_theme' => 'default']);
    }

    public function test_non_admin_cannot_access_the_page(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $this->actingAs(User::factory()->create())->get('/admin/store-theme')->assertForbidden();
    }

    public function test_cairo_schedule_is_saved_in_utc_and_activates_at_the_selected_time(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(StoreTheme::class)
            ->set('data.active_theme', 'black-friday')
            ->set('data.theme_starts_at', '2026-12-02 03:23')
            ->set('data.theme_ends_at', '2026-12-02 04:23')
            ->call('save')->assertHasNoFormErrors();

        $settings = StoreSetting::findOrFail(1);
        $this->assertSame('2026-12-02 01:23:00', $settings->theme_starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-02 02:23:00', $settings->theme_ends_at->format('Y-m-d H:i:s'));

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 01:22:59', 'UTC'));
        $this->assertSame('default', app(StoreThemeService::class)->resolve($settings)['active_theme']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 01:23:00', 'UTC'));
        $this->assertSame('black-friday', app(StoreThemeService::class)->resolve($settings)['active_theme']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 02:23:01', 'UTC'));
        $this->assertSame('default', app(StoreThemeService::class)->resolve($settings)['active_theme']);
    }
}
