<?php

namespace App\Models\StoreSettings;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class AnnouncementItem extends Model
{
    use HasTranslations;

    protected $fillable = ['text', 'icon', 'url', 'copy_code', 'is_active', 'sort_order'];
    public array $translatable = ['text'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
