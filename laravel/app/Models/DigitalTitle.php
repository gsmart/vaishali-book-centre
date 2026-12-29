<?php

namespace App\Models;

use App\Contracts\Sellable;
use App\Models\Concerns\HasCategory;
use App\Support\PageList;
use App\Support\PrivateFiles;
use Database\Factories\DigitalTitleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * A catalogue read on the website, sold for a period or free in the Archives.
 * The PDF and its pages are private; App\Services\TitlePages sets those columns.
 */
#[Fillable(['title', 'slug', 'edition', 'description', 'category_id', 'catalogue_id', 'is_free', 'price_paise', 'months', 'preview_pages', 'rights_note', 'is_active'])]
class DigitalTitle extends Model implements Sellable
{
    /** @use HasFactory<DigitalTitleFactory> */
    use HasCategory, HasFactory;

    protected $attributes = ['is_free' => false, 'price_paise' => 0, 'months' => 12, 'is_active' => false, 'is_demo' => false, 'pages_total' => 0, 'pages_ready' => 0];

    protected function casts(): array
    {
        return [
            'is_free' => 'boolean',
            'price_paise' => 'integer',
            'months' => 'integer',
            'rights_cleared_at' => 'datetime',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'pages_total' => 'integer',
            'pages_ready' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (DigitalTitle $title) {
            if (blank($title->slug)) {
                $slug = Str::slug($title->title) ?: 'title';
                $title->slug = self::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(5)) : $slug;
            }
        });
        static::deleted(function (DigitalTitle $title) {
            PrivateFiles::delete($title->pdf_path);
            PrivateFiles::deleteFolder($title->page_folder);
        });
    }

    /** The printed catalogue this is the digital edition of. */
    public function catalogue(): BelongsTo
    {
        return $this->belongsTo(Catalogue::class);
    }

    public function orders(): MorphMany
    {
        return $this->morphMany(Order::class, 'item');
    }

    /** On the site: switched on, rights cleared and every page ready. Demo titles never show on the live site. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('rights_cleared_at')->where('pages_total', '>', 0)->whereColumn('pages_ready', 'pages_total')
            ->when(app()->isProduction() && ! auth()->user()?->isTeam(), fn (Builder $q) => $q->where('is_demo', false));
    }

    public function isPublished(): bool
    {
        return $this->is_active && ! $this->missing() && (! $this->is_demo || ! app()->isProduction() || (bool) auth()->user()?->isTeam());
    }

    /** @return array<int, string> what is needed before it can be shown */
    public function missing(): array
    {
        return array_keys(array_filter([
            'the PDF' => ! $this->pages_total,
            'all pages prepared' => $this->pages_total && $this->pages_ready < $this->pages_total,
            'the digital rights confirmed' => ! $this->rights_cleared_at,
            'a price' => ! $this->is_free && ! $this->price_paise,
        ]));
    }

    /** @return array<int, int> pages anybody may read */
    public function previewPageNumbers(): array
    {
        return PageList::parse($this->preview_pages, $this->pages_ready);
    }

    public function pagePath(int $page): string
    {
        return "{$this->page_folder}/{$page}.webp";
    }

    public function coverPath(): string
    {
        return "{$this->page_folder}/cover.webp";
    }

    /** The version makes browsers fetch the new cover when the PDF is replaced. */
    public function coverUrl(): string
    {
        return route('digital.cover', [$this->slug, 'v' => substr(md5((string) $this->page_folder), 0, 8)]);
    }

    public function url(): string
    {
        return route('digital.show', $this->slug);
    }

    public function saleName(): string
    {
        return $this->edition ? "{$this->title} ({$this->edition})" : $this->title;
    }

    public function isForSale(): bool
    {
        return $this->isPublished() && ! $this->is_free;
    }
}
