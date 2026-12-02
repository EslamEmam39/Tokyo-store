<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Cart\CartService;
use App\Services\Checkout\PlaceCashOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderConfirmationController extends Controller
{
    public function store(Request $request, CartService $cartService, PlaceCashOrderService $orders): RedirectResponse
    {
        $data = $request->validate(['confirmation_token' => ['required', 'string', 'size:64']]);
        $review = $request->session()->get('checkout.review');
        $contact = $request->session()->get('checkout.contact');
        $address = $request->session()->get('checkout.address');
        $delivery = $request->session()->get('checkout.delivery');
        $payment = $request->session()->get('checkout.payment');
        $userId = $request->user()?->id;
        if (! is_array($review) || ! is_string($review['token'] ?? null) || ! hash_equals($review['token'], $data['confirmation_token']) || ($review['user_id'] ?? null) !== $userId || ! is_array($review['snapshot'] ?? null)) {
            throw ValidationException::withMessages(['checkout' => __('Please review your order again.')]);
        }
        if (! is_array($contact) || ! is_array($address) || ! is_array($delivery) || ! is_array($payment) || ($contact['user_id'] ?? null) !== $userId || ($address['user_id'] ?? null) !== $userId || ($delivery['user_id'] ?? null) !== $userId || ($payment['user_id'] ?? null) !== $userId || ($delivery['method'] ?? null) !== 'standard' || ($payment['method'] ?? null) !== 'cash_on_delivery' || ($address['city_id'] ?? null) !== ($review['city_id'] ?? null) || ($delivery['city_id'] ?? null) !== ($review['city_id'] ?? null) || ($payment['city_id'] ?? null) !== ($review['city_id'] ?? null)) {
            throw ValidationException::withMessages(['checkout' => __('Please complete your checkout details again.')]);
        }
        Validator::make($contact, ['email' => ['required', 'email', 'max:255'], 'phone' => ['required', 'string', 'max:30']])->validate();
        Validator::make($address, ['city_id' => ['required', 'integer'], 'recipient_name' => ['required', 'string', 'max:255'], 'street_address' => ['required', 'string', 'max:255']])->validate();
        $cart = $cartService->current($request);
        $order = $orders->place($cart, $contact, $address, $review['snapshot'], $review['token'], $userId);
        $request->session()->put('checkout.confirmed_order', ['id' => $order->id, 'user_id' => $userId]);

        return redirect()->route('checkout.success', $order);
    }

    public function show(Request $request, Order $order): Response
    {
        $confirmed = $request->session()->get('checkout.confirmed_order');
        $ownsOrder = $request->user() && $order->user_id === $request->user()->id;
        $ownsGuestSession = $order->user_id === null && is_array($confirmed) && ($confirmed['user_id'] ?? null) === null && ($confirmed['id'] ?? null) === $order->id && ! $request->user();
        abort_unless($ownsOrder || $ownsGuestSession, 404);

        return Inertia::render('checkout/Success', ['order' => ['number' => $order->number, 'total_piasters' => $order->total_piasters]]);
    }
}
