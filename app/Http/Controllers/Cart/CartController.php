<?php

namespace App\Http\Controllers\Cart;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\StoreCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request, CartService $service): Response
    {
        return Inertia::render('cart/Index', ['items' => $service->items($request)]);
    }

    public function store(StoreCartItemRequest $request, CartService $service): RedirectResponse
    {
        $cart = $service->current($request);
        DB::transaction(function () use ($request, $cart): void {
            Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $variant = ProductVariant::with(['product.brand', 'product.category'])->findOrFail($request->integer('variant_id'));
            $existing = $cart->items()->where('product_variant_id', $variant->id)->first();
            $quantity = ($existing?->quantity ?? 0) + $request->integer('quantity');
            $this->validateAvailability($variant, $quantity);
            $cart->items()->updateOrCreate(['product_variant_id' => $variant->id], ['quantity' => $quantity]);
        });

        return back()->with('cart_success', 'Added to your bag.');
    }

    public function update(UpdateCartItemRequest $request, int $item, CartService $service): RedirectResponse
    {
        $cart = $service->current($request);
        DB::transaction(function () use ($cart, $item, $request): void {
            Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cartItem = $cart->items()->with('variant.product.brand', 'variant.product.category')->findOrFail($item);
            $this->validateAvailability($cartItem->variant, $request->integer('quantity'));
            $cartItem->update(['quantity' => $request->integer('quantity')]);
        });

        return back();
    }

    public function destroy(Request $request, int $item, CartService $service): RedirectResponse
    {
        $service->current($request)->items()->findOrFail($item)->delete();

        return back();
    }

    private function validateAvailability(ProductVariant $variant, int $quantity): void
    {
        $product = $variant->product;
        if (! $product->is_active || ! $product->brand->is_active || ! $product->category->is_active || $quantity > $variant->stock || $quantity > 100) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is not available.']);
        }
    }
}
