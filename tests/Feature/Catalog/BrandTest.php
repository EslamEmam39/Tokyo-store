<?php

namespace Tests\Feature\Catalog;

use App\Models\Brand;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_stores_translations_and_is_active_by_default(): void
    {
        $brand = Brand::create(['name' => ['en' => 'Nike', 'ar' => 'نايكي'], 'slug' => 'nike']);

        $this->assertTrue($brand->fresh()->is_active);
        $this->assertSame('نايكي', $brand->fresh()->getTranslation('name', 'ar'));
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike']);
        $this->expectException(QueryException::class);
        Brand::create(['name' => ['en' => 'Other'], 'slug' => 'nike']);
    }
}
