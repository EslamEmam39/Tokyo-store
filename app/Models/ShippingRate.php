<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['governorate_id', 'price_piasters', 'min_days', 'max_days', 'is_active'])]
class ShippingRate extends Model
{
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price_piasters' => 'integer', 'min_days' => 'integer', 'max_days' => 'integer'];
    }
}
