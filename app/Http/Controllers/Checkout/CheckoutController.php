<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\StoreContactRequest;
use App\Http\Requests\Checkout\StoreShippingAddressRequest;
use App\Http\Requests\Checkout\StorePaymentMethodRequest;
use App\Models\City;
use App\Models\Governorate;
use App\Models\ShippingRate;
use App\Services\Cart\CartService;
use App\Services\Shipping\ShippingQuoteService;
use App\Services\Checkout\ReviewSnapshotService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function show(Request $request, CartService $cart, ShippingQuoteService $shipping, ReviewSnapshotService $review): Response
    {
        $data = $request->validate([
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
        ]);

        $items = $cart->items($request);
        $subtotal = array_sum(array_map(fn (array $item): int => $item['price_piasters'] * $item['quantity'], $items));
        $governorates = Governorate::whereHas('shippingRate', fn ($query) => $query->where('is_active', true)->whereNotNull('price_piasters')->where('price_piasters', '>=', 0))
            ->whereHas('cities', fn ($query) => $query->where('is_active', true))
            ->with(['cities' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
            ->orderBy('id')->get();

        $city = isset($data['city_id']) ? City::find($data['city_id']) : null;
        $price = $city ? $shipping->priceFor($city->governorate_id, $subtotal) : null;
        if ($city && $price === null) {
            throw ValidationException::withMessages(['city_id' => __('The selected city is unavailable for delivery.')]);
        }

        $contact = $request->session()->get('checkout.contact');
        $contactSaved = is_array($contact) && ($contact['user_id'] ?? null) === $request->user()?->id && isset($contact['email'], $contact['phone']);
        if (! is_array($contact) || ($contact['user_id'] ?? null) !== $request->user()?->id) {
            $contact = ['email' => $request->user()?->email ?? '', 'phone' => $request->user()?->profile?->phone ?? ''];
        }
        $address = $request->session()->get('checkout.address');
        if (! is_array($address) || ($address['user_id'] ?? null) !== $request->user()?->id || ! $contactSaved) {
            $address = null;
        }
        $savedCity = $address ? City::whereKey($address['city_id'] ?? null)->where('is_active', true)->first() : null;
        $addressReady = $savedCity && $shipping->priceFor($savedCity->governorate_id, $subtotal) !== null;
        $rate = $addressReady ? ShippingRate::where('governorate_id', $savedCity->governorate_id)->where('is_active', true)->first() : null;
        $delivery = $request->session()->get('checkout.delivery');
        $deliveryReady = $addressReady && is_array($delivery) && ($delivery['user_id'] ?? null) === $request->user()?->id && ($delivery['city_id'] ?? null) === $savedCity->id && ($delivery['method'] ?? null) === 'standard';
        $payment = $request->session()->get('checkout.payment');
        $paymentReady = $deliveryReady && is_array($payment) && ($payment['user_id'] ?? null) === $request->user()?->id && ($payment['city_id'] ?? null) === $savedCity->id && ($payment['method'] ?? null) === 'cash_on_delivery';
        $step = match ($request->query('step')) {
            'review' => $paymentReady ? 'review' : ($deliveryReady ? 'payment' : ($contactSaved && $addressReady ? 'delivery' : ($contactSaved ? 'shipping' : 'contact'))),
            'payment' => $contactSaved && $deliveryReady ? 'payment' : ($contactSaved && $addressReady ? 'delivery' : ($contactSaved ? 'shipping' : 'contact')),
            'delivery' => $contactSaved && $addressReady ? 'delivery' : ($contactSaved ? 'shipping' : 'contact'),
            'shipping' => $contactSaved ? 'shipping' : 'contact',
            default => 'contact',
        };
        if (in_array($step, ['delivery', 'payment', 'review'], true) && $savedCity) {
            $city = $savedCity;
            $price = $shipping->priceFor($city->governorate_id, $subtotal);
        }
        if ($step === 'review' && $price !== null) {
            $request->session()->put('checkout.review', [
                'user_id' => $request->user()?->id,
                'city_id' => $city->id,
                'token' => Str::random(64),
                'snapshot' => $review->snapshot($items, $price),
            ]);
        }

        return Inertia::render('checkout/Index', [
            'step' => $step,
            'confirmationToken' => $step === 'review' ? $request->session()->get('checkout.review.token') : null,
            'contact' => ['email' => $contact['email'], 'phone' => $contact['phone']],
            'shippingAddress' => $address ? collect($address)->except('user_id')->all() : null,
            'deliveryOption' => $rate ? ['code' => 'standard', 'price_piasters' => $shipping->priceFor($savedCity->governorate_id, $subtotal), 'min_days' => $rate->min_days, 'max_days' => $rate->max_days] : null,
            'items' => $items,
            'governorates' => $governorates->map(fn (Governorate $governorate): array => [
                'id' => $governorate->id,
                'name' => $governorate->getTranslation('name', app()->getLocale()),
                'cities' => $governorate->cities->map(fn (City $city): array => [
                    'id' => $city->id,
                    'name' => $city->getTranslation('name', app()->getLocale()),
                ])->values()->all(),
            ])->values()->all(),
            'selectedCityId' => $city?->id,
            'subtotalPiasters' => $subtotal,
            'shippingPiasters' => $price,
        ]);
    }

    public function storeContact(StoreContactRequest $request): RedirectResponse
    {
        $request->session()->forget('checkout.review');
        $request->session()->put('checkout.contact', [
            ...$request->validated(),
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->route('checkout.show', ['step' => 'shipping']);
    }

    public function storeAddress(StoreShippingAddressRequest $request, CartService $cart, ShippingQuoteService $shipping): RedirectResponse
    {
        $contact = $request->session()->get('checkout.contact');
        if (! is_array($contact) || ($contact['user_id'] ?? null) !== $request->user()?->id || ! isset($contact['email'], $contact['phone'])) {
            return redirect()->route('checkout.show');
        }

        $items = $cart->items($request);
        $subtotal = array_sum(array_map(fn (array $item): int => $item['price_piasters'] * $item['quantity'], $items));
        if ($shipping->priceFor($request->integer('governorate_id'), $subtotal) === null) {
            throw ValidationException::withMessages(['city_id' => __('The selected city is unavailable for delivery.')]);
        }

        $address = $request->validated();
        unset($address['governorate_id']);
        $request->session()->put('checkout.address', [...$address, 'user_id' => $request->user()?->id]);
        $request->session()->forget('checkout.delivery');
        $request->session()->forget('checkout.payment');
        $request->session()->forget('checkout.review');

        return redirect()->route('checkout.show', ['step' => 'delivery', 'city_id' => $address['city_id']]);
    }

    public function storeDelivery(Request $request, CartService $cart, ShippingQuoteService $shipping): RedirectResponse
    {
        $request->validate(['method' => ['required', Rule::in(['standard'])]]);
        $contact = $request->session()->get('checkout.contact');
        $address = $request->session()->get('checkout.address');
        $userId = $request->user()?->id;
        if (! is_array($contact) || ($contact['user_id'] ?? null) !== $userId || ! isset($contact['email'], $contact['phone'])) {
            return redirect()->route('checkout.show');
        }
        if (! is_array($address) || ($address['user_id'] ?? null) !== $userId) {
            return redirect()->route('checkout.show', ['step' => 'shipping']);
        }
        $city = City::whereKey($address['city_id'] ?? null)->where('is_active', true)->first();
        $items = $cart->items($request);
        $subtotal = array_sum(array_map(fn (array $item): int => $item['price_piasters'] * $item['quantity'], $items));
        if (! $city || $shipping->priceFor($city->governorate_id, $subtotal) === null) {
            $request->session()->forget('checkout.delivery');
            return redirect()->route('checkout.show', ['step' => 'shipping'])->withErrors(['city_id' => __('The selected city is unavailable for delivery.')]);
        }
        $request->session()->put('checkout.delivery', ['method' => 'standard', 'city_id' => $city->id, 'user_id' => $userId]);
        $request->session()->forget('checkout.review');

        return redirect()->route('checkout.show', ['step' => 'payment', 'city_id' => $city->id]);
    }

    public function storePayment(StorePaymentMethodRequest $request, CartService $cart, ShippingQuoteService $shipping): RedirectResponse
    {
        $userId = $request->user()?->id;
        $contact = $request->session()->get('checkout.contact');
        $address = $request->session()->get('checkout.address');
        $delivery = $request->session()->get('checkout.delivery');
        if (! is_array($contact) || ($contact['user_id'] ?? null) !== $userId || ! isset($contact['email'], $contact['phone'])) {
            return redirect()->route('checkout.show');
        }
        if (! is_array($address) || ($address['user_id'] ?? null) !== $userId) {
            return redirect()->route('checkout.show', ['step' => 'shipping']);
        }
        $city = City::whereKey($address['city_id'] ?? null)->where('is_active', true)->first();
        $items = $cart->items($request);
        $subtotal = array_sum(array_map(fn (array $item): int => $item['price_piasters'] * $item['quantity'], $items));
        if (! $city || $shipping->priceFor($city->governorate_id, $subtotal) === null) {
            $request->session()->forget(['checkout.delivery', 'checkout.payment']);
            return redirect()->route('checkout.show', ['step' => 'shipping'])->withErrors(['city_id' => __('The selected city is unavailable for delivery.')]);
        }
        if (! is_array($delivery) || ($delivery['user_id'] ?? null) !== $userId || ($delivery['city_id'] ?? null) !== $city->id || ($delivery['method'] ?? null) !== 'standard') {
            return redirect()->route('checkout.show', ['step' => 'delivery']);
        }
        $request->session()->put('checkout.payment', ['method' => 'cash_on_delivery', 'city_id' => $city->id, 'user_id' => $userId]);
        $request->session()->forget('checkout.review');

        return redirect()->route('checkout.show', ['step' => 'review']);
    }
}
