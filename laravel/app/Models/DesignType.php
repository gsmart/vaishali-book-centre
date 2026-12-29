<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;

/** Master: a file format designs are available in, e.g. PS, CDR, AI, EPS, Hand sketch. */
#[Fillable(['name', 'sort_order', 'is_active'])]
class DesignType extends Model
{
    protected $attributes = ['is_active' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function catalogues(): MorphToMany
    {
        return $this->morphedByMany(Catalogue::class, 'design_typeable');
    }

    public function designs(): MorphToMany
    {
        return $this->morphedByMany(Design::class, 'design_typeable');
    }

    /** Choices for a product form: active types, plus any hidden one the product already uses. */
    public static function optionsFor(Design|Catalogue|null $product = null): Collection
    {
        return self::active()->ordered()->get()
            ->merge($product?->exists ? $product->designTypes : [])
            ->unique('id')->values();
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }
}
