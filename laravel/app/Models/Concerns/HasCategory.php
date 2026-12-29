<?php

namespace App\Models\Concerns;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasCategory
{
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** In this category or one of its subcategories. */
    public function scopeInCategory(Builder $query, Category $category): void
    {
        $query->whereIn('category_id', [$category->id, ...$category->children()->pluck('id')]);
    }
}
