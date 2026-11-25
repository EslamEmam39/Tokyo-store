<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends Model
{
    protected $fillable = ['product_id', 'user_id', 'author', 'rating', 'title', 'body'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ProductReviewVote::class);
    }
}
