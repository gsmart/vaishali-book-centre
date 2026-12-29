<?php

namespace App\Models;

use App\Contracts\Product;
use App\Models\Concerns\CanTrend;
use App\Models\Concerns\HasCategory;
use App\Models\Concerns\Searchable;
use App\Support\Uploads;
use Database\Factories\BoxFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['category_id', 'code', 'name', 'slug', 'description', 'specifications', 'material', 'sizes', 'colours', 'image', 'is_featured', 'is_active'])]
class Box extends Model implements Product
{
    /** @use HasFactory<BoxFactory> */
    use CanTrend, HasCategory, HasFactory, Searchable;

    protected static function booted(): void
    {
        static::saving(function (Box $box) {
            if (blank($box->slug)) {
                $box->slug = Str::slug($box->name.'-'.$box->code);
            }
        });

        static::deleted(fn (Box $box) => Uploads::delete($box->image));
    }

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Visible on the public site: active and in an active category. */
    public function scopePublished(Builder $query): void
    {
        $query->active()->whereHas('category', fn ($q) => $q->active());
    }

    /** Featured first, then newest. */
    public function scopeRanked(Builder $query): void
    {
        $query->orderByDesc('is_featured')->orderByDesc('created_at')->orderByDesc('id');
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    public function url(): string
    {
        return route('boxes.show', $this);
    }

    public function previewUrl(): string
    {
        return Uploads::url($this->image);
    }

    /** @return array<int, string> */
    public function sizeList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->sizes))));
    }

    /** @return array<int, string> */
    public function colourList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->colours))));
    }
}
