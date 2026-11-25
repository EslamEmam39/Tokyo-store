<?php

namespace App\Services\Wishlist;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WishlistService
{
    public function ids(Request $request): array
    {
        $guestIds = $request->session()->get('wishlist', []);
        if (! $request->user()) {
            return $this->visibleIds($guestIds);
        }

        if ($guestIds) {
            $userId = $request->user()->id;
            $validIds = Product::whereIn('id', $guestIds)->pluck('id');
            DB::transaction(function () use ($userId, $validIds): void {
                foreach ($validIds as $productId) {
                    DB::table('wishlist_items')->insertOrIgnore(['user_id' => $userId, 'product_id' => $productId, 'created_at' => now(), 'updated_at' => now()]);
                }
            });
            $request->session()->forget('wishlist');
        }

        return $this->visibleIds(DB::table('wishlist_items')->where('user_id', $request->user()->id)->pluck('product_id')->all());
    }

    private function visibleIds(array $ids): array
    {
        return Product::whereIn('id', $ids)->where('is_active', true)
            ->whereHas('brand', fn ($query) => $query->where('is_active', true))
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->pluck('id')->all();
    }

    public function add(Request $request, Product $product): void
    {
        if ($request->user()) {
            $this->ids($request);
            DB::table('wishlist_items')->insertOrIgnore(['user_id' => $request->user()->id, 'product_id' => $product->id, 'created_at' => now(), 'updated_at' => now()]);
            return;
        }

        $ids = $request->session()->get('wishlist', []);
        $request->session()->put('wishlist', array_values(array_unique([...$ids, $product->id])));
    }

    public function remove(Request $request, Product $product): void
    {
        if ($request->user()) {
            $this->ids($request);
            DB::table('wishlist_items')->where('user_id', $request->user()->id)->where('product_id', $product->id)->delete();
            return;
        }

        $request->session()->put('wishlist', array_values(array_filter($request->session()->get('wishlist', []), fn ($id) => (int) $id !== $product->id)));
    }
}
