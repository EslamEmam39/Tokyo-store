<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_a_category_image(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateCategory::class)
            ->fillForm(['name_en' => 'Shoes', 'name_ar' => 'أحذية', 'image' => [UploadedFile::fake()->image('shoes.jpg')]])
            ->call('create')->assertHasNoFormErrors();
        $category = Category::where('slug', 'shoes')->firstOrFail();
        Storage::disk('public')->assertExists($category->image);
    }

    public function test_non_admin_cannot_open_categories(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/categories')->assertForbidden();
    }

    public function test_admin_can_create_and_edit_category(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/categories/create')->assertOk();

        Livewire::test(CreateCategory::class)
            ->fillForm(['name_en' => 'Shoes', 'name_ar' => 'أحذية', 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::where('slug', 'shoes')->firstOrFail();
        $this->assertSame('أحذية', $category->getTranslation('name', 'ar'));
        $this->assertSame('Shoes', $category->getTranslation('name', 'en'));
        $this->get('/admin/categories/'.$category->id.'/edit')->assertOk();
        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name_en' => 'Sneakers', 'name_ar' => 'حذاء رياضي', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'sneakers', 'is_active' => false]);
        $this->assertSame('حذاء رياضي', $category->fresh()->getTranslation('name', 'ar'));
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Category::create(['name' => 'Shoes', 'slug' => 'shoes']);
        $this->get('/admin/categories/create')->assertOk();

        Livewire::test(CreateCategory::class)
            ->fillForm(['name_en' => 'Shoes', 'name_ar' => 'أخرى', 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['name_en']);
    }
}
