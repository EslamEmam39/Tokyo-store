<?php

namespace Tests\Feature\StoreSettings;

use App\Enums\UserRole;
use App\Filament\Resources\AnnouncementItems\Pages\CreateAnnouncementItem;
use App\Filament\Resources\AnnouncementItems\Pages\EditAnnouncementItem;
use App\Models\StoreSettings\AnnouncementItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnnouncementItemAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_and_edits_translated_announcements(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateAnnouncementItem::class)->fillForm(['text_en' => 'Track order', 'text_ar' => 'تتبع الطلب', 'icon' => 'package', 'url' => '/orders', 'copy_code' => 'STEPUP10', 'sort_order' => 2, 'is_active' => true])->call('create')->assertHasNoFormErrors();
        $item = AnnouncementItem::firstOrFail();
        $this->assertSame('تتبع الطلب', $item->getTranslation('text', 'ar'));
        $this->assertSame('STEPUP10', $item->copy_code);
        Livewire::test(EditAnnouncementItem::class, ['record' => $item->id])->fillForm(['text_en' => 'Updated', 'is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Updated', $item->fresh()->getTranslation('text', 'en'));
        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_invalid_links_are_rejected_and_non_admin_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateAnnouncementItem::class)->fillForm(['text_en' => 'Test', 'text_ar' => 'تجربة', 'url' => '//example.com', 'sort_order' => 0])->call('create')->assertHasFormErrors(['url']);
        $this->actingAs(User::factory()->create())->get('/admin/announcement-items')->assertForbidden();
    }

    public function test_storefront_receives_active_announcements_in_order_and_locale(): void
    {
        $this->withoutVite();
        AnnouncementItem::create(['text' => ['en' => 'Second', 'ar' => 'الثاني'], 'icon' => 'tag', 'url' => '/products', 'copy_code' => 'STEPUP10', 'sort_order' => 2, 'is_active' => true]);
        AnnouncementItem::create(['text' => ['en' => 'First', 'ar' => 'الأول'], 'icon' => 'truck', 'sort_order' => 1, 'is_active' => true]);
        AnnouncementItem::create(['text' => ['en' => 'Hidden', 'ar' => 'مخفي'], 'sort_order' => 0, 'is_active' => false]);
        $this->withSession(['storefront_locale' => 'ar'])->get('/')->assertInertia(fn (Assert $page) => $page->has('storeSettings.announcements', 2)->where('storeSettings.announcements.0.text', 'الأول')->where('storeSettings.announcements.0.icon', 'truck')->where('storeSettings.announcements.1.url', '/products')->where('storeSettings.announcements.1.copy_code', 'STEPUP10'));
    }
}
