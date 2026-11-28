<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class StoreCartItemRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['variant_id' => ['required', 'integer', 'exists:product_variants,id'], 'quantity' => ['required', 'integer', 'min:1', 'max:100']];
    }

    public function messages(): array
    {
        return ['variant_id.required' => __('cart.variant_invalid'), 'variant_id.integer' => __('cart.variant_invalid'), 'variant_id.exists' => __('cart.variant_invalid'), 'quantity.required' => __('cart.quantity_invalid'), 'quantity.integer' => __('cart.quantity_invalid'), 'quantity.min' => __('cart.quantity_invalid'), 'quantity.max' => __('cart.quantity_invalid')];
    }
}
