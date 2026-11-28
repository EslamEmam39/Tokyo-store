<?php

namespace App\Services\Shipping;

use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use InvalidArgumentException;

class ShippingQuoteService
{
    public function priceFor(int $governorateId, int $subtotalPiasters): ?int
    {
        if ($subtotalPiasters < 0) {
            throw new InvalidArgumentException('Subtotal must not be negative.');
        }

        $rate = ShippingRate::where('governorate_id', $governorateId)->where('is_active', true)->first();
        if (! $rate || $rate->price_piasters === null || $rate->price_piasters < 0) {
            return null;
        }

        $threshold = ShippingSetting::find(1)?->free_shipping_threshold_piasters;

        return $threshold !== null && $threshold > 0 && $subtotalPiasters >= $threshold ? 0 : $rate->price_piasters;
    }
}
