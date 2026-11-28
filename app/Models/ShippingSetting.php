<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['free_shipping_threshold_piasters'])]
class ShippingSetting extends Model
{
    protected $table = 'shipping_settings';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['free_shipping_threshold_piasters' => 'integer'];
    }
}
