<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use App\Models\SizeGuide;
use App\Models\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_open_products(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/products')->assertForbidden();
    }

    public function test_product_view_shows_details_and_is_protected(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/shoe.jpg', 'image');
        Storage::disk('public')->put('products/shoe-side.jpg', 'image');
        $category = Category::create(['name' => ['en' => 'Sneakers'], 'slug' => 'sneakers']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $size = $guide->entries()->create(['us' => '8.5', 'eu' => '42']);
        $color = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $product = \App\Models\Product::create(['name' => ['en' => 'Air Force', 'ar' => 'إير فورس'], 'description' => ['en' => '<p>Comfortable <strong>shoe</strong></p><script>alert(1)</script>'], 'slug' => 'air-force', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size->id, 'sku' => 'air-white-8', 'stock' => 3]);
        $product->images()->create(['path' => 'products/shoe.jpg', 'color_id' => $color->id]);
        $product->images()->create(['path' => 'products/shoe-side.jpg', 'color_id' => $color->id]);

        $this->actingAs(User::factory()->create())->get('/admin/products/'.$product->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->get('/admin/products')->assertOk()->assertSee('/admin/products/'.$product->id);
        $this->get('/admin/products/'.$product->id)
            ->assertOk()->assertSee('Air Force')->assertSee('إير فورس')->assertSee('<strong>shoe</strong>', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee('air-white-8')->assertSee('8.5')->assertSee(Storage::disk('public')->url('products/shoe.jpg'))->assertSee(Storage::disk('public')->url('products/shoe-side.jpg'))->assertSeeInOrder(['Product overview', 'Product images']);
    }

    public function test_product_table_search_and_stock_filter(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $entry = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $attributes = ['category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000];
        $inStock = \App\Models\Product::create($attributes + ['name' => ['en' => 'Air Force', 'ar' => 'حذاء أبيض'], 'slug' => 'air-force']);
        $outOfStock = \App\Models\Product::create($attributes + ['name' => ['en' => 'Runner', 'ar' => 'حذاء جري'], 'slug' => 'runner']);
        $inStock->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $entry->id, 'sku' => 'air-white-8', 'stock' => 3]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/products')->assertOk();
        Livewire::test(ListProducts::class)->searchTable('أبيض')->assertCanSeeTableRecords([$inStock])->assertCanNotSeeTableRecords([$outOfStock]);
        Livewire::test(ListProducts::class)->filterTable('in_stock')->assertCanSeeTableRecords([$inStock])->assertCanNotSeeTableRecords([$outOfStock]);
    }

    public function test_admin_can_create_product_with_translations_and_egp_price(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes', 'ar' => 'أحذية'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike', 'ar' => 'نايكي'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $entry = $guide->entries()->create(['us' => '8.5', 'eu' => '42']);
        $color = Color::create(['name' => ['en' => 'Black', 'ar' => 'أسود'], 'code' => 'black']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/products/create')->assertOk();
        Livewire::test(CreateProduct::class)
            ->fillForm(['name_en' => 'Running Shoe', 'name_ar' => 'حذاء جري', 'description_en' => '<p>A <strong>comfortable</strong> shoe</p>', 'description_ar' => '<p>حذاء <strong>مريح</strong></p>', 'details_en' => '<p>Leather upper</p>', 'details_ar' => '<p>جزء علوي من الجلد</p>', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000, 'is_active' => false, 'is_best_seller' => true, 'is_limited_drop' => true, 'variants' => [['color_id' => $color->id, 'size_guide_entry_id' => $entry->id, 'sku' => 'test-42', 'stock' => 3]]])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('products', ['slug' => 'running-shoe', 'price_piasters' => 15000, 'is_best_seller' => true]);
        $product = \App\Models\Product::where('slug', 'running-shoe')->firstOrFail();
        $this->assertTrue($product->is_limited_drop);
        $this->assertSame('<p>Leather upper</p>', $product->getTranslation('details', 'en'));
        $this->assertSame('<p>جزء علوي من الجلد</p>', $product->getTranslation('details', 'ar'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])->fillForm(['is_limited_drop' => false, 'details_en' => '<p>Updated details</p>'])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($product->fresh()->is_limited_drop);
        $this->assertSame('<p>Updated details</p>', $product->fresh()->getTranslation('details', 'en'));
        $this->assertSame('<p>A <strong>comfortable</strong> shoe</p>', $product->getTranslation('description', 'en'));
        $this->assertSame('<p>حذاء <strong>مريح</strong></p>', $product->getTranslation('description', 'ar'));
        $this->assertDatabaseHas('product_variants', ['sku' => 'test-42', 'size_guide_id' => $guide->id, 'size_guide_entry_id' => $entry->id, 'stock' => 3]);
    }

    public function test_admin_can_upload_product_image(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/products/create')->assertOk();
        Livewire::test(CreateProduct::class)
            ->fillForm(['name_en' => 'Air Force', 'name_ar' => 'اير فورس', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'images' => [['path' => [UploadedFile::fake()->image('shoe.jpg')]]]])
            ->call('create')->assertHasNoFormErrors();
        $image = \App\Models\ProductImage::firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        $product = $image->product;
        $this->get('/admin/products')->assertOk()->assertSee(Storage::disk('public')->url($image->path));
        $this->get('/admin/products/'.$product->id.'/edit')->assertOk();
        $edit = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()]);
        $this->assertStringContainsString($image->path, json_encode($edit->get('data.images'), JSON_UNESCAPED_SLASHES));
    }

    public function test_admin_can_replace_an_existing_product_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/old.jpg', 'old image');
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $product = \App\Models\Product::create(['name' => ['en' => 'Shoe', 'ar' => 'حذاء'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100]);
        $image = $product->images()->create(['path' => 'products/old.jpg']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['images' => ['record-'.$image->id => ['path' => [UploadedFile::fake()->image('replacement.jpg')], 'color_id' => null]]])
            ->call('save')->assertHasNoFormErrors();

        $this->assertNotSame('products/old.jpg', $image->fresh()->path);
        Storage::disk('public')->assertExists($image->fresh()->path);
    }

    public function test_admin_can_delete_product_and_its_related_records(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $entry = $guide->entries()->create(['us' => '8']);
        $color = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $product = \App\Models\Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100]);
        $variant = $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $entry->id, 'sku' => 'white-8', 'stock' => 2]);
        $image = $product->images()->create(['path' => 'products/example.jpg']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/products')->assertOk();
        Livewire::test(ListProducts::class)->callTableAction('delete', $product);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        $this->assertDatabaseHas('colors', ['id' => $color->id]);
    }

    public function test_admin_can_delete_product_from_edit_page(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $product = \App\Models\Product::create(['name' => ['en' => 'Shoe', 'ar' => 'حذاء'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/products/'.$product->id.'/edit')->assertOk();
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])->callAction('delete');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
