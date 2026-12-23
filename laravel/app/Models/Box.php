<?php

namespace App\Models;

use Database\Factories\BoxFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['category_id', 'code', 'name', 'slug', 'description', 'specifications', 'material', 'sizes', 'colours', 'image', 'is_featured', 'is_active'])]
class Box extends Model
{
    /** @use HasFactory<BoxFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Box $box) {
            if (blank($box->slug)) {
                $box->slug = Str::slug($box->name.'-'.$box->code);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function imageUrl(): string
    {
        return $this->image
            ? Storage::disk(config('filesystems.uploads'))->url($this->image)
            : asset('theme/media/product/jewellery01.webp');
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
