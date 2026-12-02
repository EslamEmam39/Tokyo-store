<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentMethodRequest extends FormRequest
{
    public function rules(): array
    {
        return ['method' => ['required', Rule::in(['cash_on_delivery'])]];
    }
}
