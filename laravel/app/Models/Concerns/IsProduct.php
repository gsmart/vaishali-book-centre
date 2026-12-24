<?php

namespace App\Models\Concerns;

use App\Models\DesignType;
use App\Models\ProductImage;
use App\Models\Review;
use App\Support\ProductRank;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** What designs and catalogues share: images, design types, reviews, price and ranking. */
trait IsProduct
{
    protected static function bootIsProduct(): void
    {
        static::saving(function (self $product) {
            if (blank($product->slug)) {
                $product->slug = Str::slug($product->title.'-'.$product->code);
            }
            $product->rank_score = $product->calculateRank();
        });

        static::deleting(function (self $product) {
            $product->images->each->delete();
            $product->reviews()->delete();
            $product->designTypes()->detach();
        });

        static::deleted(fn (self $product) => self::deleteUpload($product->preview_image));
    }

    public function designTypes(): MorphToMany
    {
        return $this->morphToMany(DesignType::class, 'design_typeable')->orderBy('sort_order')->orderBy('name');
    }

    public function images(): MorphMany
    {
        return $this->morphMany(ProductImage::class, 'imageable')->orderBy('id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function approvedReviews(): MorphMany
    {
        return $this->reviews()->whereNotNull('approved_at');
    }

    /** Featured first, then most sold + most recent (App\Support\ProductRank). */
    public function scopeRanked(Builder $query): void
    {
        $query->orderByDesc('is_featured')->orderByDesc('rank_score')->orderByDesc('id');
    }

    public function calculateRank(): int
    {
        $reviews = $this->exists ? $this->approvedReviews()->toBase()->selectRaw('count(*) as total, avg(rating) as average')->first() : null;

        return ProductRank::score((int) $this->sold_count, $this->created_at ?? now(), (float) $reviews?->average, (int) $reviews?->total);
    }

    public function previewUrl(): string
    {
        return $this->preview_image ? self::uploadUrl($this->preview_image) : asset('theme/media/product/jewellery01.webp');
    }

    /** @return array<int, string> cover first, then the extra images */
    public function galleryUrls(): array
    {
        return [$this->previewUrl(), ...$this->images->map(fn (ProductImage $image) => $image->url())];
    }

    /**
     * "Metal: 22K gold" lines as a table; lines without a colon get an empty label.
     *
     * @return array<int, array{string, string}>
     */
    public function specificationRows(): array
    {
        return collect(preg_split('/\R/', (string) $this->specifications))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->map(fn (string $line) => str_contains($line, ':') ? array_map('trim', explode(':', $line, 2)) : ['', $line])
            ->values()->all();
    }

    /** Price in rupees for forms and display, e.g. 2000.00 */
    public function priceInRupees(): string
    {
        return number_format($this->price_paise / 100, 2, '.', '');
    }

    public function formattedPrice(): string
    {
        return '₹'.number_format($this->price_paise / 100, 2);
    }

    /** Paths under theme/ ship with the site; everything else is on the uploads disk. */
    public static function uploadUrl(string $path): string
    {
        return str_starts_with($path, 'theme/') ? asset($path) : Storage::disk(config('filesystems.uploads'))->url($path);
    }

    public static function deleteUpload(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'theme/')) {
            Storage::disk(config('filesystems.uploads'))->delete($path);
        }
    }
}
