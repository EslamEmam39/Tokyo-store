<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;

Route::get('/', HomeController::class)->name('home');


Route::get('/products/{slug}', [ProductController::class, 'show'])->name('storefront.products.show');
