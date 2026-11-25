<?php

namespace Tests\Feature\Storefront;

use App\Enums\UserRole;
use App\Filament\Resources\StoreBenefits\Pages\CreateStoreBenefit;
use App\Filament\Resources\StoreBenefits\Pages\EditStoreBenefit;
use App\Models\StoreBenefit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StoreBenefitResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_edit_translated_benefits(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateStoreBenefit::class)->fillForm(['text_en' => 'Free shipping', 'text_ar' => 'شحن مجاني', 'icon' => 'shipping', 'sort_order' => 1, 'is_active' => true])->call('create')->assertHasNoFormErrors();
        $benefit = StoreBenefit::firstOrFail();
        $this->assertSame('شحن مجاني', $benefit->getTranslation('text', 'ar'));
        Livewire::test(EditStoreBenefit::class, ['record' => $benefit->id])->fillForm(['text_en' => 'Updated shipping', 'is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Updated shipping', $benefit->fresh()->getTranslation('text', 'en'));
        $this->assertFalse($benefit->fresh()->is_active);
    }

    public function test_non_admin_cannot_manage_benefits(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/store-benefits')->assertForbidden();
    }
}
