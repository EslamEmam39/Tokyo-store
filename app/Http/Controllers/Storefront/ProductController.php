<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\Brand;
use App\Models\Color;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'integer', 'min:1'],
            'size' => ['nullable', 'string', 'max:20'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'in_stock' => ['nullable', 'boolean'],
            'sale' => ['nullable', 'boolean'],
            'best_sellers' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:newest,price_low,price_high'],
        ]);

        $query = Product::query()->where('is_active', true)
            ->whereHas('brand', fn ($q) => $q->where('is_active', true))
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with(['brand', 'category', 'images', 'variants.color.primaryColor', 'variants.color.secondaryColor', 'variants.sizeGuideEntry']);
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('name->en', 'like', '%'.$search.'%')->orWhere('name->ar', 'like', '%'.$search.'%'));
        }
        if (! empty($filters['category'])) $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
        if (! empty($filters['brand'])) $query->whereHas('brand', fn ($q) => $q->where('slug', $filters['brand']));
        if (! empty($filters['sale'])) $query->whereColumn('original_price_piasters', '>', 'price_piasters');
        if (! empty($filters['best_sellers'])) $query->where('is_best_seller', true);
        if (isset($filters['min_price'])) $query->where('price_piasters', '>=', (int) round($filters['min_price'] * 100));
        if (isset($filters['max_price'])) $query->where('price_piasters', '<=', (int) round($filters['max_price'] * 100));
        if (! empty($filters['color']) || ! empty($filters['size']) || ! empty($filters['in_stock'])) {
            $query->whereHas('variants', function ($q) use ($filters): void {
                if (! empty($filters['color'])) $q->whereHas('color', fn ($color) => $color->whereKey($filters['color'])->orWhere('primary_color_id', $filters['color'])->orWhere('secondary_color_id', $filters['color']));
                if (! empty($filters['size'])) $q->whereHas('sizeGuideEntry', fn ($s) => $s->where('us', $filters['size']));
                if (! empty($filters['in_stock'])) $q->where('stock', '>', 0);
            });
        }
        match ($filters['sort'] ?? 'newest') {
            'price_low' => $query->orderBy('price_piasters')->orderByDesc('id'),
            'price_high' => $query->orderByDesc('price_piasters')->orderByDesc('id'),
            default => $query->latest('id'),
        };
        $products = $query->paginate(12)->withQueryString()->through(fn (Product $product): array => [
            'id' => $product->id, 'name' => $product->getTranslation('name', app()->getLocale()), 'slug' => $product->slug,
            'brand' => $product->brand->getTranslation('name', app()->getLocale()), 'category' => $product->category->getTranslation('name', app()->getLocale()),
            'price_piasters' => $product->price_piasters, 'original_price_piasters' => $product->original_price_piasters,
            'image_url' => $product->images->first() ? Storage::disk('public')->url($product->images->first()->path) : null,
            'variants' => $product->variants->map(fn ($variant): array => ['id' => $variant->id, 'color_id' => $variant->color_id, 'size' => $variant->sizeGuideEntry->us, 'stock' => $variant->stock]),
            'images' => $product->images->map(fn ($image): array => ['url' => Storage::disk('public')->url($image->path), 'color_id' => $image->color_id]),
            'colors' => $product->variants->map(fn ($variant) => $variant->color)->unique('id')->values()->map(fn ($color): array => [
                'id' => $color->id, 'name' => $color->getTranslation('name', app()->getLocale()), 'hex_code' => $color->primaryColor?->hex_code ?? $color->hex_code, 'secondary_hex_code' => $color->secondaryColor?->hex_code,
                'image_url' => ($image = $product->images->firstWhere('color_id', $color->id)) ? Storage::disk('public')->url($image->path) : null,
            ]),
        ]);

        return Inertia::render('products/Index', [
            'products' => $products, 'filters' => (object) $filters,
            'categories' => Category::where('is_active', true)->get()->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->getTranslation('name', app()->getLocale())]),
            'brands' => Brand::where('is_active', true)->get()->map(fn ($b) => ['slug' => $b->slug, 'name' => $b->getTranslation('name', app()->getLocale())]),
            'colors' => Color::whereNull('primary_color_id')->whereNull('secondary_color_id')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->getTranslation('name', app()->getLocale())]),
        ]);
    }
    public function category(string $slug): Response
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $products = Product::query()->where('category_id', $category->id)->where('is_active', true)
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->with(['brand', 'category', 'images', 'variants.color.primaryColor', 'variants.color.secondaryColor', 'variants.sizeGuideEntry'])->latest('id')->get();

        return Inertia::render('products/Category', [
            'category' => $category->getTranslation('name', app()->getLocale()),
            'products' => $products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->getTranslation('name', app()->getLocale()),
                'slug' => $product->slug,
                'brand' => $product->brand->getTranslation('name', app()->getLocale()),
                'category' => $category->getTranslation('name', app()->getLocale()),
                'price_piasters' => $product->price_piasters,
                'original_price_piasters' => $product->original_price_piasters,
                'image_url' => $product->images->first() ? Storage::disk('public')->url($product->images->first()->path) : null,
                'variants' => $product->variants->map(fn ($variant): array => ['id' => $variant->id, 'color_id' => $variant->color_id, 'size' => $variant->sizeGuideEntry->us, 'stock' => $variant->stock]),
                'images' => $product->images->map(fn ($image): array => ['url' => Storage::disk('public')->url($image->path), 'color_id' => $image->color_id]),
                'colors' => $product->variants->map(fn ($variant) => $variant->color)->unique('id')->values()->map(fn ($color): array => [
                    'id' => $color->id,
                    'name' => $color->getTranslation('name', app()->getLocale()),
                    'hex_code' => $color->primaryColor?->hex_code ?? $color->hex_code,
                    'secondary_hex_code' => $color->secondaryColor?->hex_code,
                    'image_url' => ($image = $product->images->firstWhere('color_id', $color->id)) ? Storage::disk('public')->url($image->path) : null,
                ]),
            ]),
        ]);
    }

    public function show(string $slug): Response
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with(['brand', 'category', 'images', 'variants.color.primaryColor', 'variants.color.secondaryColor', 'variants.sizeGuideEntry', 'sizeGuide.entries'])
            ->firstOrFail();

        return Inertia::render('products/Show', ['product' => [
            'id' => $product->id,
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
                'hex_code' => $variant->color->primaryColor?->hex_code ?? $variant->color->hex_code,
                'secondary_hex_code' => $variant->color->secondaryColor?->hex_code,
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
