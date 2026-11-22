<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\Colors\Pages\CreateColor;
use App\Filament\Resources\Colors\Pages\ListColors;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ColorResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_translated_color(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/colors/create')->assertOk();
        Livewire::test(CreateColor::class)->fillForm(['name_en' => 'White', 'name_ar' => 'أبيض', 'code' => 'white', 'hex_code' => '#FFFFFF'])->call('create')->assertHasNoFormErrors();
        $this->assertSame('أبيض', Color::where('code', 'white')->firstOrFail()->getTranslation('name', 'ar'));
        $this->assertSame('#FFFFFF', Color::where('code', 'white')->firstOrFail()->hex_code);
    }

    public function test_invalid_hex_color_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateColor::class)->fillForm(['name_en' => 'Red', 'name_ar' => 'أحمر', 'code' => 'red', 'hex_code' => 'invalid'])->call('create')->assertHasFormErrors(['hex_code']);
    }

    public function test_non_admin_cannot_access_colors(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/colors')->assertForbidden();
    }

    public function test_unlinked_color_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $color = Color::create(['name' => ['en' => 'White', 'ar' => 'أبيض'], 'code' => 'white']);
        $this->get('/admin/colors')->assertOk();
        Livewire::test(ListColors::class)->callTableAction('delete', $color);
        $this->assertDatabaseMissing('colors', ['id' => $color->id]);
    }

    public function test_color_linked_to_variant_or_image_is_not_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100]);
        $variantColor = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $imageColor = Color::create(['name' => ['en' => 'Red'], 'code' => 'red']);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $variantColor->id, 'size_guide_entry_id' => $size->id, 'sku' => 'white-8', 'stock' => 1]);
        $product->images()->create(['path' => 'products/example.jpg', 'color_id' => $imageColor->id]);
        $this->get('/admin/colors')->assertOk();
        Livewire::test(ListColors::class)->callTableAction('delete', $variantColor)->assertNotified('لا يمكن حذف اللون');
        Livewire::test(ListColors::class)->callTableAction('delete', $imageColor)->assertNotified('لا يمكن حذف اللون');
        $this->assertDatabaseHas('colors', ['id' => $variantColor->id]);
        $this->assertDatabaseHas('colors', ['id' => $imageColor->id]);
    }
}
