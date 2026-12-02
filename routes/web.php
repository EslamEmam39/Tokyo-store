<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LocaleController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Cart\CartController;
use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Checkout\OrderConfirmationController;
use App\Http\Controllers\Wishlist\WishlistController;
use App\Http\Controllers\Review\ReviewController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\OtpResendController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\PasswordResetVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\DeleteAccountController;
use Illuminate\Http\Request;
use Inertia\Inertia;

Route::get('/', HomeController::class)->name('home');
Route::middleware('guest')->group(function () {
    Route::get('/account/access', function (Request $request) {
        $request->session()->put('url.intended', route('account.show'));

        return Inertia::render('account/AccessRequired');
    })->name('account.access');
    Route::get('/login', fn () => Inertia::render('auth/SignIn'))->name('login');
    Route::get('/register', fn () => Inertia::render('auth/SignUp'))->name('customer.register');
    Route::get('/forgot-password', fn () => Inertia::render('auth/ForgotPassword'))->name('customer.password.request');
    Route::get('/verify-otp', fn (Request $request) => $request->session()->has('auth.pending_verification') ? Inertia::render('auth/VerifyOtp', ['purpose' => 'verify_email']) : redirect('/login'))->name('customer.otp.show');
    Route::get('/forgot-password/verify', fn (Request $request) => $request->session()->has('auth.pending_password_reset') ? Inertia::render('auth/VerifyOtp', ['purpose' => 'reset_password']) : redirect('/forgot-password'))->name('customer.password.verify.show');
});
// Authentication Routes
Route::post('/login', [SessionController::class, 'store'])->middleware(['guest', 'throttle:5,1'])->name('customer.login.store');
Route::post('/register', [RegistrationController::class, 'store'])->middleware(['guest', 'throttle:5,1'])->name('customer.register.store');
Route::post('/verify-otp', [OtpVerificationController::class, 'store'])->middleware(['guest', 'throttle:10,1'])->name('customer.otp.verify');
Route::post('/verify-otp/resend', [OtpResendController::class, 'store'])->middleware(['guest', 'throttle:5,1'])->name('customer.otp.resend');
Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware(['guest', 'throttle:5,1'])->name('customer.password.email');
Route::post('/forgot-password/verify', [PasswordResetVerificationController::class, 'store'])->middleware(['guest', 'throttle:10,1'])->name('customer.password.verify');
Route::get('/reset-password', [NewPasswordController::class, 'show'])->middleware(['guest', 'throttle:30,1'])->name('customer.password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware(['guest', 'throttle:5,1'])->name('customer.password.update');
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('customer.logout');
Route::get('/account', [ProfileController::class, 'show'])->middleware('auth')->name('account.show');
Route::get('/account/settings', [ProfileController::class, 'show'])->middleware('auth')->name('account.settings');
Route::post('/account/profile', [ProfileController::class, 'update'])->middleware('auth')->name('account.profile.update');
Route::post('/account/password', [PasswordController::class, 'update'])->middleware(['auth', 'throttle:5,1'])->name('account.password.update');
Route::delete('/account', [DeleteAccountController::class, 'destroy'])->middleware(['auth', 'throttle:5,1'])->name('account.destroy');
// Locale
Route::post('/locale', LocaleController::class)->name('locale.update');
// Newsletter
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->middleware(['signed', 'throttle:30,1'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'confirmUnsubscribe'])
    ->middleware(['signed', 'throttle:30,1'])->name('newsletter.unsubscribe.confirm');
// Category Routes
Route::get('/categories/{slug}', [ProductController::class, 'category'])->name('storefront.categories.show');
// Product and Review
Route::get('/products', [ProductController::class, 'index'])->name('storefront.products.index');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('storefront.products.show');
Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');
Route::post('/reviews/{review}/helpful', [ReviewController::class, 'helpful'])->middleware('throttle:30,1')->name('reviews.helpful');
// Cart Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/contact', [CheckoutController::class, 'storeContact'])->name('checkout.contact.store');
Route::post('/checkout/shipping-address', [CheckoutController::class, 'storeAddress'])->name('checkout.address.store');
Route::post('/checkout/delivery', [CheckoutController::class, 'storeDelivery'])->name('checkout.delivery.store');
Route::post('/checkout/payment', [CheckoutController::class, 'storePayment'])->name('checkout.payment.store');
Route::post('/checkout/confirm', [OrderConfirmationController::class, 'store'])->middleware('throttle:20,1')->name('checkout.confirm');
Route::get('/checkout/success/{order}', [OrderConfirmationController::class, 'show'])->name('checkout.success');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
// Wishlist Routes
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::put('/wishlist/{product}', [WishlistController::class, 'store'])->name('wishlist.store');
Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
