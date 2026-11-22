<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'code', 'hex_code'])]
class Color extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];
}
