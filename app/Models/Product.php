<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'description', 'details', 'slug', 'category_id', 'brand_id', 'size_guide_id', 'price_piasters', 'original_price_piasters', 'is_active', 'is_best_seller', 'is_limited_drop'])]
class Product extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description', 'details'];

    public function isNew(): bool
    {
        return $this->created_at !== null && $this->created_at->greaterThan(now()->subDays(30)) && $this->created_at->lessThanOrEqualTo(now());
    }

    public function scopeNewArrival(Builder $query): void
    {
        $query->where('created_at', '>', now()->subDays(30))->where('created_at', '<=', now());
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_best_seller' => 'boolean', 'is_limited_drop' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function sizeGuide(): BelongsTo
    {
        return $this->belongsTo(SizeGuide::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }
}
