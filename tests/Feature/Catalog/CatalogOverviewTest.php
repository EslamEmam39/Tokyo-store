<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Widgets\Catalog\CatalogOverview;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_real_catalog_counts(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Brand'], 'slug' => 'brand']);
        $guide = SizeGuide::create(['name' => 'Guide']);
        $size = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $base = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100];
        $available = Product::create($base + ['name' => ['en' => 'Available'], 'slug' => 'available', 'is_active' => true]);
        Product::create($base + ['name' => ['en' => 'Empty'], 'slug' => 'empty', 'is_active' => true]);
        Product::create($base + ['name' => ['en' => 'Hidden'], 'slug' => 'hidden', 'is_active' => false]);
        $available->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'available-white-8', 'stock' => 2]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin')->assertOk()->assertSeeLivewire(CatalogOverview::class);
        Livewire::test(CatalogOverview::class)->assertSeeInOrder(['Total products', '3', 'Visible products', '2', 'Visible products out of stock', '1']);
    }
}
