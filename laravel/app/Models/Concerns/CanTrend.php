<?php

namespace App\Models\Concerns;

use App\Models\TrendingProduct;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Can be chosen for Trending Products on the home page. */
trait CanTrend
{
    protected static function bootCanTrend(): void
    {
        static::deleting(fn (self $product) => $product->trending()->delete());
    }

    public function trending(): MorphOne
    {
        return $this->morphOne(TrendingProduct::class, 'product');
    }
}
