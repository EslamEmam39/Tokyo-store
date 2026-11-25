<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\CustomerProof;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $query = Product::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->withCount('reviews')->withAvg('reviews', 'rating')->with(['brand', 'category', 'images', 'variants.color.primaryColor', 'variants.color.secondaryColor', 'variants.sizeGuideEntry']);

        $format = fn ($products) => $products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->getTranslation('name', app()->getLocale()),
                'slug' => $product->slug,
                'brand' => $product->brand->getTranslation('name', app()->getLocale()),
                'category' => $product->category->getTranslation('name', app()->getLocale()),
                'is_new' => $product->isNew(), 'is_limited_drop' => $product->is_limited_drop, 'reviews_count' => $product->reviews_count, 'reviews_avg_rating' => $product->reviews_avg_rating === null ? null : (float) $product->reviews_avg_rating,
                'price_piasters' => $product->price_piasters,
                'original_price_piasters' => $product->original_price_piasters,
                'image_url' => $product->images->first() ? Storage::disk('public')->url($product->images->first()->path) : null,
                'variants' => $product->variants->map(fn ($variant): array => ['id' => $variant->id, 'color_id' => $variant->color_id, 'size' => $variant->sizeGuideEntry->us, 'stock' => $variant->stock]),
                'images' => $product->images->map(fn ($image): array => [
                    'url' => Storage::disk('public')->url($image->path),
                    'color_id' => $image->color_id,
                ]),
                'colors' => $product->variants->map(fn ($variant) => $variant->color)->unique('id')->values()->map(fn ($color): array => [
                    'id' => $color->id,
                    'name' => $color->getTranslation('name', app()->getLocale()),
                    'hex_code' => $color->primaryColor?->hex_code ?? $color->hex_code,
                    'secondary_hex_code' => $color->secondaryColor?->hex_code,
                    'image_url' => ($image = $product->images->firstWhere('color_id', $color->id)) ? Storage::disk('public')->url($image->path) : null,
                ]),
            ]);

        $arrivalsQuery = (clone $query)->newArrival();
        $arrivalCategories = Category::where('is_active', true)
            ->whereIn('id', Product::query()->select('category_id')->where('is_active', true)->newArrival()->whereHas('brand', fn ($brand) => $brand->where('is_active', true)))
            ->orderBy('id')->get();

        return Inertia::render('Welcome', [
            'newArrivals' => $format((clone $arrivalsQuery)->latest('created_at')->latest('id')->limit(6)->get()),
            'newArrivalsByCategory' => $arrivalCategories->map(fn (Category $category): array => [
                'slug' => $category->slug,
                'name' => $category->getTranslation('name', app()->getLocale()),
                'products' => $format((clone $arrivalsQuery)->where('category_id', $category->id)->latest('created_at')->latest('id')->limit(6)->get()),
            ]),
            'bestSellers' => $format((clone $query)->where('is_best_seller', true)->latest('id')->limit(6)->get()),
            'customerProofs' => CustomerProof::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->map(fn (CustomerProof $proof): array => [
                'id' => $proof->id,
                'image' => Storage::disk('public')->url($proof->image),
                'alt' => $proof->description ?: 'Customer feedback from '.$proof->platform,
                'platform' => $proof->platform,
                'note' => $proof->description,
            ]),
            'categories' => Category::query()->where('is_active', true)->orderBy('id')->get()->map(fn (Category $category): array => [
                'name' => $category->getTranslation('name', app()->getLocale()),
                'href' => route('storefront.categories.show', $category->slug),
                'image_url' => $category->image ? Storage::disk('public')->url($category->image) : null,
            ]),
        ]);
    }
}
