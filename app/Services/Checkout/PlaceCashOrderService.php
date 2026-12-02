<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\City;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\Shipping\ShippingQuoteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceCashOrderService
{
    public function place(Cart $cart, array $contact, array $address, array $review, string $checkoutKey, ?int $userId): Order
    {
        return DB::transaction(function () use ($cart, $contact, $address, $review, $checkoutKey, $userId): Order {
            $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $keyHash = hash('sha256', $cart->id.':'.$checkoutKey);
            $existing = Order::where('checkout_key_hash', $keyHash)->first();
            if ($existing) {
                return $existing;
            }

            $cartItems = $cart->items()->orderBy('product_variant_id')->get();
            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'The shopping bag is empty.']);
            }
            $variants = ProductVariant::whereIn('id', $cartItems->pluck('product_variant_id'))->orderBy('id')->lockForUpdate()->with(['product.brand', 'product.category', 'color', 'sizeGuideEntry'])->get()->keyBy('id');
            $items = [];
            foreach ($cartItems as $item) {
                $variant = $variants->get($item->product_variant_id);
                if (! $variant || ! $variant->product || ! $variant->product->brand || ! $variant->product->category || $item->quantity < 1 || $item->quantity > 100) {
                    throw ValidationException::withMessages(['cart' => 'The shopping bag has changed.']);
                }
                $product = $variant->product;
                $items[] = ['id' => $item->id, 'quantity' => $item->quantity, 'price_piasters' => $product->price_piasters, 'available' => $product->is_active && $product->brand->is_active && $product->category->is_active && $variant->stock >= $item->quantity];
            }
            $subtotal = array_sum(array_map(fn (array $item): int => $item['price_piasters'] * $item['quantity'], $items));
            $city = City::whereKey($address['city_id'])->where('is_active', true)->with('governorate')->first();
            $shipping = $city ? app(ShippingQuoteService::class)->priceFor($city->governorate_id, $subtotal) : null;
            if ($shipping === null || ! app(ReviewSnapshotService::class)->matches($review, $items, $shipping) || collect($items)->contains(fn (array $item): bool => ! $item['available'])) {
                throw ValidationException::withMessages(['cart' => 'The shopping bag or delivery price has changed.']);
            }

            $order = Order::create(['number' => 'TOK-'.Str::upper(Str::random(20)), 'checkout_key_hash' => $keyHash, 'user_id' => $userId, 'payment_method' => 'cash_on_delivery', 'subtotal_piasters' => $subtotal, 'shipping_piasters' => $shipping, 'total_piasters' => $subtotal + $shipping]);
            $order->address()->create(['city_id' => $city->id, 'city_name' => $city->getTranslations('name'), 'governorate_name' => $city->governorate->getTranslations('name'), 'contact_email' => $contact['email'], 'contact_phone' => $contact['phone'], 'recipient_name' => $address['recipient_name'], 'street_address' => $address['street_address'], 'district' => $address['district'] ?? null, 'building' => $address['building'] ?? null, 'apartment' => $address['apartment'] ?? null, 'delivery_notes' => $address['delivery_notes'] ?? null]);
            foreach ($cartItems as $item) {
                $variant = $variants->get($item->product_variant_id);
                $product = $variant->product;
                $order->items()->create(['product_variant_id' => $variant->id, 'product_name' => $product->getTranslations('name'), 'brand_name' => $product->brand->getTranslations('name'), 'color_name' => $variant->color->getTranslations('name'), 'size_us' => $variant->sizeGuideEntry->us, 'sku' => $variant->sku, 'quantity' => $item->quantity, 'unit_price_piasters' => $product->price_piasters, 'line_total_piasters' => $product->price_piasters * $item->quantity]);
                $variant->decrement('stock', $item->quantity);
            }
            $cart->items()->delete();

            return $order;
        }, 3);
    }
}
