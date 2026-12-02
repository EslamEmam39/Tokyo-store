<?php

namespace App\Models\StoreSettings;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class StoreSetting extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'tagline', 'footer_description'];

    protected function casts(): array
    {
        return ['theme_starts_at' => 'datetime', 'theme_ends_at' => 'datetime'];
    }
}
