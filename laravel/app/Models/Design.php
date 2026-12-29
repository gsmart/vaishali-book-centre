<?php

namespace App\Models;

use App\Contracts\Product;
use App\Enums\DesignStatus;
use App\Enums\LicenceType;
use App\Enums\Role;
use App\Models\Concerns\HasCategory;
use App\Models\Concerns\IsProduct;
use App\Services\Library;
use Database\Factories\DesignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Note: designer_id, status and the review fields are deliberately NOT
 * mass assignable. Controllers set them explicitly so a designer can never
 * post their way into someone else's design or into "approved".
 */
#[Fillable(['category_id', 'code', 'title', 'slug', 'description', 'specifications', 'price_paise', 'preview_image', 'is_featured', 'sold_count', 'licence', 'is_members_only'])]
class Design extends Model implements Product
{
    /** @use HasFactory<DesignFactory> */
    use HasCategory, HasFactory, IsProduct;

    protected $attributes = [
        'status' => 'draft',
        'sold_count' => 0,
        'is_members_only' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => DesignStatus::class,
            'price_paise' => 'integer',
            'is_featured' => 'boolean',
            'sold_count' => 'integer',
            'licence' => LicenceType::class,
            'is_members_only' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(fn (Design $design) => $design->wasChanged('status')
            && Activity::record("Design {$design->code} is now {$design->status->label()}", $design, $design->review_note));
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', DesignStatus::Approved);
    }

    /** On the public site for whoever is looking: members-only designs need a membership. */
    public function scopePublished(Builder $query): void
    {
        $query->listed()->when(! app(Library::class)->hasVault(auth()->user()), fn (Builder $q) => $q->where('is_members_only', false));
    }

    /** Approved, in an active category, and by VBC or a designer who is on the site. */
    public function scopeListed(Builder $query): void
    {
        $query->approved()
            ->whereHas('category', fn (Builder $q) => $q->active())
            ->whereHas('designer', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('role', '!=', Role::Designer)
                ->orWhereHas('designerProfile', fn (Builder $q) => $q->visible())));
    }

    public function url(): string
    {
        return route('designs.show', $this->slug);
    }

    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('designer_id', $user->id);
    }
}
