<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable(['text', 'icon', 'sort_order', 'is_active'])]
class StoreBenefit extends Model
{
    use HasTranslations;

    public array $translatable = ['text'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
