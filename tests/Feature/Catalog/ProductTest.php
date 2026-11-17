<?php

namespace Tests\Feature\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_stock_is_independent_and_combinations_are_unique(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes', 'ar' => 'أحذية'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike', 'ar' => 'نايكي'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $product = Product::create(['name' => ['en' => 'Shoe', 'ar' => 'حذاء'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000]);
        $color = Color::create(['name' => ['en' => 'Black', 'ar' => 'أسود'], 'code' => 'black']);
        $size1 = $guide->entries()->create(['us' => '8.5', 'uk' => '7.5', 'eu' => '42', 'cm' => '26.5']);
        $size2 = $guide->entries()->create(['us' => '9.5', 'uk' => '8.5', 'eu' => '43', 'cm' => '27.5']);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size1->id, 'sku' => 'shoe-black-42', 'stock' => 2]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size2->id, 'sku' => 'shoe-black-43', 'stock' => 5]);
        $this->assertSame([2, 5], $product->variants()->orderBy('id')->pluck('stock')->all());
        $this->expectException(QueryException::class);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $size1->id, 'sku' => 'different', 'stock' => 1]);
    }

    public function test_variant_cannot_use_size_from_another_guide(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Men']);
        $other = SizeGuide::create(['name' => 'Women']);
        $entry = $other->entries()->create(['us' => '8']);
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 15000]);
        $color = Color::create(['name' => ['en' => 'Black'], 'code' => 'black']);
        $this->expectException(QueryException::class);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $color->id, 'size_guide_entry_id' => $entry->id, 'sku' => 'invalid', 'stock' => 1]);
    }

    public function test_each_color_has_its_own_sizes_and_stock(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes']);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $guide = SizeGuide::create(['name' => 'Shoes']);
        $size41 = $guide->entries()->create(['us' => '8', 'eu' => '41']);
        $size42 = $guide->entries()->create(['us' => '8.5', 'eu' => '42']);
        $white = Color::create(['name' => ['en' => 'White'], 'code' => 'white']);
        $red = Color::create(['name' => ['en' => 'Red'], 'code' => 'red']);
        $product = Product::create(['name' => ['en' => 'Air Force'], 'slug' => 'air-force', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $white->id, 'size_guide_entry_id' => $size41->id, 'sku' => 'white-41', 'stock' => 2]);
        $product->variants()->create(['size_guide_id' => $guide->id, 'color_id' => $red->id, 'size_guide_entry_id' => $size42->id, 'sku' => 'red-42', 'stock' => 5]);
        $this->assertSame([$size41->id], $product->variants()->where('color_id', $white->id)->pluck('size_guide_entry_id')->all());
        $this->assertSame([$size42->id], $product->variants()->where('color_id', $red->id)->pluck('size_guide_entry_id')->all());
        $this->assertSame(5, $product->variants()->where('color_id', $red->id)->firstOrFail()->stock);
    }
}
