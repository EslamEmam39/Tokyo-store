<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_is_active_by_default(): void
    {
        $category = Category::create(['name' => 'Shoes', 'slug' => 'shoes']);

        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_duplicate_slug_is_rejected_by_database(): void
    {
        Category::create(['name' => 'Shoes', 'slug' => 'shoes']);

        $this->expectException(QueryException::class);
        Category::create(['name' => 'Other', 'slug' => 'shoes']);
    }
}
