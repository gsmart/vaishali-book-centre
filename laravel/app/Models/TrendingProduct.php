<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A product the owner picked for the home page. See App\Services\TrendingProducts. */
#[Fillable(['product_type', 'product_id', 'position'])]
class TrendingProduct extends Model
{
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function product(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /** Leaves out products that were hidden after they were picked. */
    public function scopeVisible(Builder $query): void
    {
        $query->whereHasMorph('product', array_values(ProductType::morphMap()), fn (Builder $q) => $q->published());
    }
}
