<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Cart\CartController;
use App\Http\Controllers\Wishlist\WishlistController;
use App\Http\Controllers\Review\ReviewController;

Route::get('/', HomeController::class)->name('home');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->middleware(['signed', 'throttle:30,1'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'confirmUnsubscribe'])->middleware(['signed', 'throttle:30,1'])->name('newsletter.unsubscribe.confirm');
Route::get('/products', [ProductController::class, 'index'])->name('storefront.products.index');
Route::get('/categories/{slug}', [ProductController::class, 'category'])->name('storefront.categories.show');


Route::get('/products/{slug}', [ProductController::class, 'show'])->name('storefront.products.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::put('/wishlist/{product}', [WishlistController::class, 'store'])->name('wishlist.store');
Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');
Route::post('/reviews/{review}/helpful', [ReviewController::class, 'helpful'])->middleware('throttle:30,1')->name('reviews.helpful');
