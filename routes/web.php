<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('storefront.products.index');
Route::get('/categories/{slug}', [ProductController::class, 'category'])->name('storefront.categories.show');


Route::get('/products/{slug}', [ProductController::class, 'show'])->name('storefront.products.show');
