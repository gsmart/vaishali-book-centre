<?php

namespace App\Models;

use App\Contracts\Product;
use App\Models\Concerns\IsProduct;
use Database\Factories\CatalogueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A catalogue shown under VBC OG > Catalogue. */
#[Fillable(['code', 'title', 'slug', 'description', 'specifications', 'price_paise', 'sold_count', 'is_featured', 'is_active'])]
class Catalogue extends Model implements Product
{
    /** @use HasFactory<CatalogueFactory> */
    use HasFactory, IsProduct;

    protected $attributes = ['is_active' => true, 'price_paise' => 0, 'sold_count' => 0];

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'sold_count' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Visible on the public site. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function url(): string
    {
        return route('catalogue.show', $this->slug);
    }
}
