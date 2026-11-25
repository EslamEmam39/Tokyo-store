<?php

namespace App\Services\Cart;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class CartService
{
    public function items(Request $request): array
    {
        $token = $request->session()->get('cart_token');
        $cart = $request->user()
            ? ($token ? $this->current($request) : Cart::where('user_id', $request->user()->id)->first())
            : ($token ? Cart::where('guest_token', hash('sha256', $token))->first() : null);

        if (! $cart) {
            return [];
        }

        return $cart->items()->with(['variant.product.brand', 'variant.product.category', 'variant.product.images', 'variant.color', 'variant.sizeGuideEntry'])->get()->map(function ($item): array {
            $variant = $item->variant;
            $product = $variant->product;
            $image = $product->images->firstWhere('color_id', $variant->color_id) ?? $product->images->first();

            return [
                'id' => $item->id, 'name' => $product->getTranslation('name', app()->getLocale()), 'slug' => $product->slug,
                'brand' => $product->brand->getTranslation('name', app()->getLocale()),
                'color' => $variant->color->getTranslation('name', app()->getLocale()), 'size' => $variant->sizeGuideEntry->us,
                'quantity' => $item->quantity, 'stock' => $variant->stock, 'price_piasters' => $product->price_piasters,
                'image_url' => $image ? Storage::disk('public')->url($image->path) : null,
                'available' => $product->is_active && $product->brand->is_active && $product->category->is_active && $variant->stock >= $item->quantity,
            ];
        })->all();
    }

    public function current(Request $request): Cart
    {
        $token = $request->session()->get('cart_token');
        if (! $request->user()) {
            if (! $token) {
                $token = Str::random(64);
                $request->session()->put('cart_token', $token);
            }

            return Cart::firstOrCreate(['guest_token' => hash('sha256', $token)]);
        }

        return DB::transaction(function () use ($request, $token): Cart {
            $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
            $guest = $token ? Cart::where('guest_token', hash('sha256', $token))->lockForUpdate()->first() : null;
            if ($guest) {
                foreach ($guest->items()->with('variant')->get() as $item) {
                    $existing = $cart->items()->where('product_variant_id', $item->product_variant_id)->first();
                    $quantity = min(($existing?->quantity ?? 0) + $item->quantity, $item->variant->stock);
                    if ($quantity > 0) {
                        $cart->items()->updateOrCreate(['product_variant_id' => $item->product_variant_id], ['quantity' => $quantity]);
                    }
                }
                $guest->delete();
                $request->session()->forget('cart_token');
            }

            return $cart;
        });
    }
}
