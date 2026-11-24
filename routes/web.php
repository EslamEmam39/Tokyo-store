<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\NewsletterController;

Route::get('/', HomeController::class)->name('home');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
Route::get('/products', [ProductController::class, 'index'])->name('storefront.products.index');
Route::get('/categories/{slug}', [ProductController::class, 'category'])->name('storefront.categories.show');


Route::get('/products/{slug}', [ProductController::class, 'show'])->name('storefront.products.show');
