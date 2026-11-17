<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class SizeGuide extends Model
{
    public function entries(): HasMany
    {
        return $this->hasMany(SizeGuideEntry::class);
    }
}
