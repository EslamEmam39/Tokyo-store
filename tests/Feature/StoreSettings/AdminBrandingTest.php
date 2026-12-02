<?php

namespace Tests\Feature\StoreSettings;

use App\Enums\UserRole;
use App\Models\StoreSettings\StoreSetting;
use App\Models\User;
use Database\Seeders\StoreSettings\StoreSettingsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_admin_use_store_identity(): void
    {
        $this->withoutVite();
        $this->seed(StoreSettingsSeeder::class);
        $setting = StoreSetting::findOrFail(1);
        $setting->setTranslation('name', 'en', 'Tokyo Shoes');
        $setting->fill(['logo' => 'settings/logo.png', 'favicon' => 'settings/icon.png'])->save();

        $logo = Storage::disk('public')->url('settings/logo.png');
        $favicon = Storage::disk('public')->url('settings/icon.png');

        $this->get('/admin/login')->assertOk()->assertSee('Tokyo Shoes')->assertSee($logo)->assertSee($favicon);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get('/admin')->assertOk()->assertSee('Tokyo Shoes')->assertSee($logo)->assertSee($favicon);

        $setting->setTranslation('name', 'en', 'New Store')->save();
        $setting->update(['favicon' => 'settings/new-icon.png']);
        $this->get('/admin')->assertOk()->assertSee('New Store')->assertSee(Storage::disk('public')->url('settings/new-icon.png'));
    }

    public function test_missing_settings_use_tokyo_fallbacks(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertSame('TOKYO', $panel->getBrandName());
        $this->assertStringContainsString('images/storefront/logo.svg', $panel->getBrandLogo()->toHtml());
        $this->assertStringContainsString('images/storefront/logo-mark.svg', $panel->getBrandLogo()->toHtml());
        $this->assertSame(asset('images/storefront/logo.svg'), $panel->getFavicon());
    }
}
