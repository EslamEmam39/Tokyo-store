<?php

namespace App\Http\Controllers\Wishlist;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    public function index(Request $request, WishlistService $wishlist): Response
    {
        $products = Product::whereIn('id', $wishlist->ids($request))->withCount('reviews')->withAvg('reviews', 'rating')->with(['brand', 'category', 'images', 'variants.color.primaryColor', 'variants.color.secondaryColor', 'variants.sizeGuideEntry'])->latest('id')->get()->map(fn (Product $product): array => [
            'id' => $product->id, 'name' => $product->getTranslation('name', app()->getLocale()), 'slug' => $product->slug,
            'brand' => $product->brand->getTranslation('name', app()->getLocale()), 'category' => $product->category->getTranslation('name', app()->getLocale()),
            'is_new' => $product->isNew(), 'is_limited_drop' => $product->is_limited_drop, 'reviews_count' => $product->reviews_count, 'reviews_avg_rating' => $product->reviews_avg_rating === null ? null : (float) $product->reviews_avg_rating,
                'price_piasters' => $product->price_piasters, 'original_price_piasters' => $product->original_price_piasters,
            'image_url' => $product->images->first() ? Storage::disk('public')->url($product->images->first()->path) : null,
            'images' => $product->images->map(fn ($image): array => ['url' => Storage::disk('public')->url($image->path), 'color_id' => $image->color_id]),
            'colors' => $product->variants->map(fn ($variant) => $variant->color)->unique('id')->values()->map(fn ($color): array => ['id' => $color->id, 'name' => $color->getTranslation('name', app()->getLocale()), 'hex_code' => $color->primaryColor?->hex_code ?? $color->hex_code, 'secondary_hex_code' => $color->secondaryColor?->hex_code, 'image_url' => ($image = $product->images->firstWhere('color_id', $color->id)) ? Storage::disk('public')->url($image->path) : null]),
            'variants' => $product->variants->map(fn ($variant): array => ['id' => $variant->id, 'color_id' => $variant->color_id, 'size' => $variant->sizeGuideEntry->us, 'stock' => $variant->stock]),
        ]);

        return Inertia::render('wishlist/Index', ['products' => $products]);
    }

    public function store(Request $request, Product $product, WishlistService $wishlist): RedirectResponse
    {
        abort_unless($product->is_active && $product->brand->is_active && $product->category->is_active, 404);
        $wishlist->add($request, $product);

        return back();
    }

    public function destroy(Request $request, Product $product, WishlistService $wishlist): RedirectResponse
    {
        $wishlist->remove($request, $product);

        return back();
    }
}
