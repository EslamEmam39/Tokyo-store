<?php

namespace Tests\Feature\StoreSettings;

use App\Models\StoreSettings\SocialLink;
use App\Models\StoreSettings\StoreSetting;
use App\Models\StoreSettings\AnnouncementItem;
use Database\Seeders\StoreSettings\SocialLinksSeeder;
use Database\Seeders\StoreSettings\StoreSettingsSeeder;
use Database\Seeders\StoreSettings\AnnouncementItemsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSettingsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_are_created_without_overwriting_admin_changes(): void
    {
        $this->seed([StoreSettingsSeeder::class, SocialLinksSeeder::class, AnnouncementItemsSeeder::class]);
        $setting = StoreSetting::findOrFail(1);
        $this->assertSame('TOKYO', $setting->getTranslation('name', 'en'));
        $this->assertNull($setting->contact_email);
        $this->assertSame(3, SocialLink::where('is_active', false)->count());
        $announcement = AnnouncementItem::firstOrFail();
        $announcement->setTranslation('text', 'en', 'Updated announcement')->save();
        $setting->setTranslation('name', 'en', 'My Store')->save();
        SocialLink::where('platform', 'instagram')->update(['url' => 'https://instagram.com/example', 'is_active' => true]);
        $this->seed([StoreSettingsSeeder::class, SocialLinksSeeder::class, AnnouncementItemsSeeder::class]);
        $this->assertSame('My Store', $setting->fresh()->getTranslation('name', 'en'));
        $this->assertDatabaseHas('social_links', ['platform' => 'instagram', 'url' => 'https://instagram.com/example', 'is_active' => true]);
        $this->assertDatabaseCount('store_settings', 1);
        $this->assertDatabaseCount('social_links', 3);
        $this->assertDatabaseCount('announcement_items', 1);
        $this->assertSame('Updated announcement', $announcement->fresh()->getTranslation('text', 'en'));
    }
}
