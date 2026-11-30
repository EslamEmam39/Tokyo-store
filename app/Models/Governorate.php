<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['code', 'name'])]
class Governorate extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    public function shippingRate(): HasOne
    {
        return $this->hasOne(ShippingRate::class);
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
