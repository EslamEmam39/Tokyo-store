<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\Brands\Pages\ListBrands;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RelatedDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_linked_brand_and_category_show_error_and_remain(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $guide = SizeGuide::create(['name' => 'Shoes']);
        Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'brand_id' => $brand->id, 'category_id' => $category->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100]);

        $this->get('/admin/brands')->assertOk();
        Livewire::test(ListBrands::class)->callTableAction('delete', $brand)->assertNotified('لا يمكن حذف العلامة التجارية');
        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
        $this->get('/admin/categories')->assertOk();
        Livewire::test(ListCategories::class)->callTableAction('delete', $category)->assertNotified('لا يمكن حذف التصنيف');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_unlinked_brand_and_category_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $this->get('/admin/brands')->assertOk();
        Livewire::test(ListBrands::class)->callTableAction('delete', $brand);
        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
        $this->get('/admin/categories')->assertOk();
        Livewire::test(ListCategories::class)->callTableAction('delete', $category);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
