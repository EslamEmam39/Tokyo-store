<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\Colors\Pages\EditColor;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class ColorCombinationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_color_option_can_be_composed_and_filter_matches_both_colors(): void
    {
        $white = Color::create(['name' => ['en' => 'White', 'ar' => 'أبيض'], 'code' => 'white', 'hex_code' => '#FFFFFF']);
        $black = Color::create(['name' => ['en' => 'Black', 'ar' => 'أسود'], 'code' => 'black', 'hex_code' => '#000000']);
        $mixed = Color::create(['name' => ['en' => 'White / Black', 'ar' => 'أبيض / أسود'], 'code' => 'white-black']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(EditColor::class, ['record' => $mixed->id])->fillForm(['primary_color_id' => $white->id, 'secondary_color_id' => $black->id])->call('save')->assertHasNoFormErrors();

        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Brand'], 'slug' => 'brand', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Shoes']);
        $size = $guide->entries()->create(['us' => '8']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true]);
        $variant = $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $mixed->id, 'size_guide_entry_id' => $size->id, 'sku' => 'mixed-8', 'stock' => 3]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $white->id, 'size_guide_entry_id' => $size->id, 'sku' => 'white-8', 'stock' => 2]);
        $product->images()->create(['color_id' => $mixed->id, 'path' => 'mixed.jpg']);
        foreach ([$white->id, $black->id] as $colorId) {
            $this->get('/products?color='.$colorId)->assertInertia(fn (Assert $page) => $page->where('products.total', 1));
        }
        $this->get('/products/shoe')->assertInertia(fn (Assert $page) => $page->has('product.variants', 2)->where('product.variants', fn ($variants) => collect($variants)->contains(fn ($item) => $item['id'] === $variant->id && $item['color'] === 'White / Black' && $item['hex_code'] === '#FFFFFF' && $item['secondary_hex_code'] === '#000000'))->where('product.images.0.color_id', $mixed->id));
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock' => 3, 'color_id' => $mixed->id]);
    }

    public function test_composite_color_cannot_repeat_the_same_base(): void
    {
        $white = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $mixed = Color::create(['name' => ['en' => 'Mixed'], 'code' => 'mixed']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(EditColor::class, ['record' => $mixed->id])->fillForm(['primary_color_id' => $white->id, 'secondary_color_id' => $white->id])->call('save')->assertHasFormErrors(['secondary_color_id']);
    }
}
