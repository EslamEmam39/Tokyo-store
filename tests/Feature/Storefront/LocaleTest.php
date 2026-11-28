<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_selection_persists_and_translates_storefront_data(): void
    {
        $category = Category::create(['name' => ['en' => 'Shoes', 'ar' => 'أحذية'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Brand', 'ar' => 'علامة'], 'slug' => 'brand', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);
        Product::create(['name' => ['en' => 'Shoe', 'ar' => 'حذاء'], 'slug' => 'shoe', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 100, 'is_active' => true]);
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('locale', 'en')->where('products.data.0.name', 'Shoe'));
        $this->from('/products')->post('/locale', ['locale' => 'ar'])->assertRedirect('/products')->assertSessionHas('storefront_locale', 'ar');
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('locale', 'ar')->where('products.data.0.name', 'حذاء')->where('navigation.categories.0.name', 'أحذية'));
        $this->get('/products/shoe')->assertInertia(fn (Assert $page) => $page->where('locale', 'ar')->where('product.name', 'حذاء'));
        $this->get('/products')->assertSee('lang="ar" dir="rtl"', false);
        $this->post('/locale', ['locale' => 'en'])->assertSessionHas('storefront_locale', 'en');
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('locale', 'en')->where('products.data.0.name', 'Shoe'))->assertSee('lang="en" dir="ltr"', false);
    }

    public function test_invalid_language_does_not_change_the_session(): void
    {
        $this->withSession(['storefront_locale' => 'en'])->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale')->assertSessionHas('storefront_locale', 'en');
    }
}
