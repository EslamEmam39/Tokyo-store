<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{

    public function show(string $slug): Response
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with(['brand', 'category', 'images', 'variants.color', 'variants.sizeGuideEntry', 'sizeGuide.entries'])
            ->firstOrFail();

        return Inertia::render('products/Show', ['product' => [
            'name' => $product->getTranslation('name', app()->getLocale()),
            'description' => Str::sanitizeHtml($product->getTranslation('description', app()->getLocale()) ?? ''),
            'slug' => $product->slug,
            'brand' => $product->brand->getTranslation('name', app()->getLocale()),
            'category' => $product->category->getTranslation('name', app()->getLocale()),
            'price_piasters' => $product->price_piasters,
            'original_price_piasters' => $product->original_price_piasters,
            'images' => $product->images->map(fn ($image): array => [
                'url' => Storage::disk('public')->url($image->path),
                'color_id' => $image->color_id,
            ]),
            'variants' => $product->variants->map(fn ($variant): array => [
                'id' => $variant->id,
                'color_id' => $variant->color_id,
                'color' => $variant->color->getTranslation('name', app()->getLocale()),
                'hex_code' => $variant->color->hex_code,
                'size_id' => $variant->size_guide_entry_id,
                'us' => $variant->sizeGuideEntry->us,
                'stock' => $variant->stock,
            ]),
            'size_guide' => $product->sizeGuide->entries->map(fn ($entry): array => [
                'us' => $entry->us,
                'uk' => $entry->uk,
                'eu' => $entry->eu,
                'cm' => $entry->cm,
            ]),
        ]]);
    }
}
