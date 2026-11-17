<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\Brands\Pages\CreateBrand;
use App\Filament\Resources\Brands\Pages\EditBrand;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BrandResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_open_brands(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/brands')->assertForbidden();
    }

    public function test_admin_can_create_and_edit_brand(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/brands/create')->assertOk();
        Livewire::test(CreateBrand::class)
            ->fillForm(['name_en' => 'Nike Air', 'name_ar' => 'نايكي', 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $brand = Brand::where('slug', 'nike-air')->firstOrFail();
        $this->assertSame('نايكي', $brand->getTranslation('name', 'ar'));
        $this->get('/admin/brands/'.$brand->id.'/edit')->assertOk();
        Livewire::test(EditBrand::class, ['record' => $brand->getRouteKey()])
            ->fillForm(['name_en' => 'Nike', 'name_ar' => 'نايك', 'is_active' => false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'slug' => 'nike', 'is_active' => false]);
        $this->assertSame('نايك', $brand->fresh()->getTranslation('name', 'ar'));
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Brand::create(['name' => ['en' => 'Nike', 'ar' => 'نايكي'], 'slug' => 'nike']);
        $this->get('/admin/brands/create')->assertOk();
        Livewire::test(CreateBrand::class)
            ->fillForm(['name_en' => 'Nike', 'name_ar' => 'أخرى', 'is_active' => true])
            ->call('create')->assertHasFormErrors(['name_en']);
    }
}
