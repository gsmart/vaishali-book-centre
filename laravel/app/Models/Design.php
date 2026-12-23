<?php

namespace App\Models;

use App\Enums\DesignStatus;
use Database\Factories\DesignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Note: designer_id, status and the review fields are deliberately NOT
 * mass assignable. Controllers set them explicitly so a designer can never
 * post their way into someone else's design or into "approved".
 */
#[Fillable(['category_id', 'code', 'title', 'slug', 'description', 'specifications', 'price_paise', 'preview_image', 'is_featured'])]
class Design extends Model
{
    /** @use HasFactory<DesignFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected static function booted(): void
    {
        static::saving(function (Design $design) {
            if (blank($design->slug)) {
                $design->slug = Str::slug($design->title.'-'.$design->code);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => DesignStatus::class,
            'price_paise' => 'integer',
            'is_featured' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', DesignStatus::Approved);
    }

    /** Visible on the public site: approved and in an active category. */
    public function scopePublished(Builder $query): void
    {
        $query->approved()->whereHas('category', fn ($q) => $q->active());
    }

    public function previewUrl(): string
    {
        return $this->preview_image
            ? Storage::disk(config('filesystems.uploads'))->url($this->preview_image)
            : asset('theme/media/product/jewellery01.webp');
    }

    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('designer_id', $user->id);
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
}
