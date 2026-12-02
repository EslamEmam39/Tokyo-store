<?php

namespace Tests\Feature\StoreSettings;

use App\Enums\UserRole;
use App\Filament\Resources\SocialLinks\Pages\EditSocialLink;
use App\Filament\Resources\StoreSettings\Pages\EditStoreSetting;
use App\Models\StoreSettings\SocialLink;
use App\Models\StoreSettings\StoreSetting;
use App\Models\User;
use Database\Seeders\StoreSettings\SocialLinksSeeder;
use Database\Seeders\StoreSettings\StoreSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StoreSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_edits_store_identity_and_social_links(): void
    {
        $this->seed([StoreSettingsSeeder::class, SocialLinksSeeder::class]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(EditStoreSetting::class, ['record' => 1])->fillForm(['name_en' => 'New Store', 'name_ar' => 'متجر جديد'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('New Store', StoreSetting::findOrFail(1)->getTranslation('name', 'en'));
        $link = SocialLink::where('platform', 'instagram')->firstOrFail();
        Livewire::test(EditSocialLink::class, ['record' => $link->id])->fillForm(['url' => 'https://instagram.com/example', 'is_active' => true])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('social_links', ['id' => $link->id, 'is_active' => true, 'url' => 'https://instagram.com/example']);
    }

    public function test_social_link_rejects_insecure_urls_and_non_admin_cannot_access_settings(): void
    {
        $this->seed([StoreSettingsSeeder::class, SocialLinksSeeder::class]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $link = SocialLink::where('platform', 'instagram')->firstOrFail();
        Livewire::test(EditSocialLink::class, ['record' => $link->id])->fillForm(['url' => 'http://example.com', 'is_active' => true])->call('save')->assertHasFormErrors(['url']);
        $this->actingAs(User::factory()->create())->get('/admin/store-settings')->assertForbidden();
    }
}
