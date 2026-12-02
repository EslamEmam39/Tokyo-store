<?php

namespace Tests\Feature\StoreSettings;

use App\Models\StoreSettings\StoreSetting;
use App\Services\StoreSettings\StoreThemeService;
use Database\Seeders\StoreSettings\StoreSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StoreThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_selected_theme_is_shared_and_changes_are_immediate(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $settings = StoreSetting::findOrFail(1);
        $settings->update(['active_theme' => 'black-friday', 'theme_promo_text' => 'Special offer', 'theme_promo_code' => 'SALE']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('storeTheme.active_theme', 'black-friday')
            ->where('storeTheme.promo_text', 'Special offer')
            ->where('storeTheme.promo_code', 'SALE'));

        $settings->update(['active_theme' => 'white-friday']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('storeTheme.active_theme', 'white-friday'));
        $this->assertDatabaseCount('store_settings', 1);
    }

    public function test_schedule_falls_back_to_default_outside_its_boundaries(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $settings = StoreSetting::findOrFail(1);
        $settings->update(['active_theme' => 'black-friday', 'theme_starts_at' => now()->addHour(), 'theme_ends_at' => now()->addHours(2), 'theme_promo_code' => 'SALE']);
        $service = app(StoreThemeService::class);

        $this->assertSame('default', $service->resolve($settings->fresh())['active_theme']);
        $this->travel(90)->minutes();
        $this->assertSame('black-friday', $service->resolve($settings->fresh())['active_theme']);
        $this->travel(31)->minutes();
        $expired = $service->resolve($settings->fresh());
        $this->assertSame('default', $expired['active_theme']);
        $this->assertNull($expired['ends_at']);
        $this->assertNull($expired['promo_code']);
    }

    public function test_active_scheduled_theme_shares_utc_end_and_server_time(): void
    {
        $this->seed(StoreSettingsSeeder::class);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-02 01:00:00', 'UTC'));
        StoreSetting::findOrFail(1)->update(['active_theme' => 'black-friday', 'theme_ends_at' => now()->addHour()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('storeTheme.ends_at', '2026-12-02T02:00:00.000000Z')
            ->where('storeTheme.server_now', '2026-12-02T01:00:00.000000Z'));
    }

    public function test_missing_unknown_or_disabled_theme_uses_default(): void
    {
        $service = app(StoreThemeService::class);
        $this->assertSame('default', $service->resolve(null)['active_theme']);
        $this->seed(StoreSettingsSeeder::class);
        $settings = StoreSetting::findOrFail(1);
        $this->assertSame('default', $service->resolve($settings)['active_theme']);
        $settings->update(['active_theme' => 'unknown']);
        $this->assertSame('default', $service->resolve($settings->fresh())['active_theme']);
    }

    public function test_initial_html_uses_the_resolved_theme_for_storefront_and_auth(): void
    {
        $this->withoutVite();
        $this->seed(StoreSettingsSeeder::class);
        $settings = StoreSetting::findOrFail(1);
        $settings->update(['active_theme' => 'black-friday']);

        $this->get('/')->assertOk()->assertSee('data-theme="black-friday"', false);
        $this->get('/login')->assertOk()->assertSee('data-theme="black-friday"', false);

        $settings->update(['theme_ends_at' => now()->subMinute()]);
        $this->get('/')->assertOk()->assertSee('data-theme="default"', false);
    }
}
