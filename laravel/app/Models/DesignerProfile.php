<?php

namespace App\Models;

use App\Enums\ProfileStatus;
use App\Enums\Role;
use App\Support\Uploads;
use Database\Factories\DesignerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A designer's page in the Designers' Gallery. The columns are the working copy; `published` holds
 * the approved copy. Status, consent and the published copy are only set by App\Services\DesignerProfiles.
 */
#[Fillable(self::CONTENT)]
class DesignerProfile extends Model
{
    /** @use HasFactory<DesignerProfileFactory> */
    use HasFactory;

    /** What gets approved and shown. */
    public const CONTENT = [
        'display_name', 'show_name', 'specialisation', 'experience_years', 'about', 'project_types',
        'skills', 'styles', 'jewellery_types', 'price_from_paise', 'price_to_paise', 'portfolio',
    ];

    public const MAX_PHOTOS = 12;

    protected $attributes = ['status' => 'draft', 'show_name' => false, 'is_demo' => false];

    protected function casts(): array
    {
        return [
            'show_name' => 'boolean',
            'experience_years' => 'integer',
            'skills' => 'array',
            'styles' => 'array',
            'jewellery_types' => 'array',
            'price_from_paise' => 'integer',
            'price_to_paise' => 'integer',
            'portfolio' => 'array',
            'status' => ProfileStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'consented_at' => 'datetime',
            'published' => 'array',
            'published_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (DesignerProfile $profile) => array_map(Uploads::delete(...), $profile->photosInUse()));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Design requests given to this designer. */
    public function jobs(): HasMany
    {
        return $this->hasMany(DesignRequest::class, 'designer_id');
    }

    /** On the site for whoever is looking. Demo designers are only ever shown to the team. */
    public function scopeVisible(Builder $query): void
    {
        $query->whereNotNull('published')
            ->whereHas('user', fn (Builder $q) => $q->active()->where('role', Role::Designer))
            ->when(! auth()->user()?->isTeam(), fn (Builder $q) => $q->where('is_demo', false));
    }

    public function isPublished(): bool
    {
        return $this->published !== null;
    }

    /** The public ID, used instead of the name unless the designer agreed to show it. */
    public function code(): string
    {
        return sprintf('VBC Designer %02d', $this->id);
    }

    public function slug(): string
    {
        return Str::slug($this->code());
    }

    public function url(): string
    {
        return route('designers.show', $this->slug());
    }

    public function publicName(): string
    {
        return $this->show_name && filled($this->display_name) ? $this->display_name : $this->code();
    }

    /** This profile as visitors see it. Never save the result. */
    public function publicVersion(): self
    {
        return (clone $this)->fill($this->published ?? []);
    }

    /** @return array<string, mixed> */
    public function content(): array
    {
        return $this->only(self::CONTENT);
    }

    /** Changes whenever the content does, so the team never approves something they have not seen. */
    public function version(): string
    {
        return md5(json_encode($this->content()));
    }

    /** @return array<int, string> fields that differ from what visitors see */
    public function unpublishedChanges(): array
    {
        if (! $this->isPublished()) {
            return [];
        }

        $changed = array_filter(self::CONTENT, fn (string $field) => $this->$field != ($this->published[$field] ?? null));

        return array_values(array_map(fn (string $field) => str_replace(['_paise', '_'], ['', ' '], $field), $changed));
    }

    /** @return array<int, string> what still has to be filled in before it can be shown */
    public function missing(): array
    {
        return array_keys(array_filter([
            'specialisation' => blank($this->specialisation),
            'about the designer' => blank($this->about),
            'at least one skill' => blank($this->skills),
            'at least one portfolio photo' => blank($this->portfolio),
        ]));
    }

    /** @return array<int, string> */
    public function photoUrls(): array
    {
        return array_map(Uploads::url(...), $this->portfolio ?? []);
    }

    /** @return array<int, string> photos in the working copy or the published one */
    public function photosInUse(): array
    {
        return array_values(array_unique([...$this->portfolio ?? [], ...$this->published['portfolio'] ?? []]));
    }

    /** @return array<int, string> */
    public function skillLabels(): array
    {
        return array_values(array_intersect_key(config('vbc.designer_skills'), array_flip($this->skills ?? [])));
    }

    /** @return array<int, string> */
    public function styleLabels(): array
    {
        return array_values(array_intersect_key(config('vbc.design_styles'), array_flip($this->styles ?? [])));
    }

    public function priceRange(): string
    {
        $rupees = fn (int $paise): string => '₹'.number_format($paise / 100);

        return match (true) {
            $this->price_from_paise && $this->price_to_paise => $rupees($this->price_from_paise).' to '.$rupees($this->price_to_paise),
            (bool) $this->price_from_paise => 'From '.$rupees($this->price_from_paise),
            (bool) $this->price_to_paise => 'Up to '.$rupees($this->price_to_paise),
            default => 'On enquiry',
        };
    }
}
