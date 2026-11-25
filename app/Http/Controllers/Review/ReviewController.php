<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active && $product->brand->is_active && $product->category->is_active, 404);
        ProductReview::create($request->validated() + ['product_id' => $product->id, 'user_id' => $request->user()?->id]);
        return back();
    }

    public function helpful(Request $request, ProductReview $review): RedirectResponse
    {
        $product = Product::with(['brand', 'category'])->findOrFail($review->product_id);
        abort_unless($product->is_active && $product->brand->is_active && $product->category->is_active, 404);
        $token = $request->session()->get('review_voter');
        if (! $token) {
            $token = Str::random(64);
            $request->session()->put('review_voter', $token);
        }
        $review->votes()->firstOrCreate(['voter_key' => hash('sha256', $token)]);
        return back();
    }
}
