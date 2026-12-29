<?php

namespace App\Models;

use App\Enums\LicenceType;
use App\Enums\RequestFileKind;
use App\Enums\RequestStatus;
use App\Support\Money;
use Database\Factories\DesignRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * A customer's request for a custom design, from the first message to the delivered files.
 * Only what the customer fills in is mass assignable; App\Services\DesignRequests sets the rest.
 */
#[Fillable(['name', 'phone', 'email', 'category_id', 'style', 'quantity', 'budget_paise', 'needed_by', 'brief', 'preferred_designer_id'])]
#[Hidden(['token'])]
class DesignRequest extends Model
{
    /** @use HasFactory<DesignRequestFactory> */
    use HasFactory;

    public const MAX_REFERENCES = 5;

    /** What the customer agrees to. */
    public const QUOTE = [
        'price_paise', 'advance_percent', 'days', 'revisions', 'licence', 'scope', 'deliverables', 'terms', 'valid_until',
    ];

    protected $attributes = ['status' => 'new', 'is_test' => false, 'revisions_used' => 0];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'previous_status' => RequestStatus::class,
            'licence' => LicenceType::class,
            'is_test' => 'boolean',
            'quantity' => 'integer',
            'budget_paise' => 'integer',
            'price_paise' => 'integer',
            'advance_percent' => 'integer',
            'commission_percent' => 'integer',
            'days' => 'integer',
            'revisions' => 'integer',
            'revisions_used' => 'integer',
            'needed_by' => 'date',
            'valid_until' => 'date',
            'due_on' => 'date',
            'quoted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'design_approved_at' => 'datetime',
            'delivered_at' => 'datetime',
            'settled_at' => 'datetime',
            'last_incoming_at' => 'datetime',
            'team_seen_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (DesignRequest $request) => $request->token ??= Str::random(48));
        // Through the model, so the stored files are deleted too.
        static::deleting(function (DesignRequest $request): void {
            $request->files->each->delete();
            $request->payments()->delete();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function preferredDesigner(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class, 'preferred_designer_id');
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class, 'designer_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DesignRequestFile::class)->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DesignRequestMessage::class)->orderBy('id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->orderBy('id');
    }

    /** The customer or designer did something the team has not opened yet. */
    public function scopeUnseen(Builder $query): void
    {
        $query->whereNotNull('last_incoming_at')
            ->where(fn (Builder $q) => $q->whereNull('team_seen_at')->orWhereColumn('team_seen_at', '<', 'last_incoming_at'));
    }

    public function isUnseen(): bool
    {
        return $this->last_incoming_at && (! $this->team_seen_at || $this->team_seen_at->lt($this->last_incoming_at));
    }

    public function code(): string
    {
        return sprintf('VBC-D%04d', $this->id);
    }

    /** The customer's private page. Whoever has this link can see the request. */
    public function trackingUrl(): string
    {
        return route('requests.show', $this->token);
    }

    public function styleLabel(): ?string
    {
        return config('vbc.design_styles')[$this->style] ?? null;
    }

    /** Files of one kind, optionally only those one side may see. @return Collection<int, DesignRequestFile> */
    public function filesOf(RequestFileKind $kind, ?string $visibleTo = null): Collection
    {
        return $this->files->where('kind', $kind)->when($visibleTo, fn ($files) => $files->whereNotNull("{$visibleTo}_at"))->values();
    }

    /** Changes with the quote, so nobody accepts one they have not seen. */
    public function quoteVersion(): string
    {
        return md5(json_encode(array_intersect_key($this->getAttributes(), array_flip(self::QUOTE)), JSON_NUMERIC_CHECK));
    }

    public function quoteHasExpired(): bool
    {
        return $this->valid_until && $this->valid_until->toDateString() < now(config('vbc.timezone'))->toDateString();
    }

    public function advancePaise(): int
    {
        return Money::percent((int) $this->price_paise, (int) $this->advance_percent);
    }

    public function paidPaise(): int
    {
        return (int) $this->payments->whereNull('voided_at')->sum('amount_paise');
    }

    public function balancePaise(): int
    {
        return max(0, (int) $this->price_paise - $this->paidPaise());
    }

    /** What the designer earns: the price without VBC's commission. */
    public function designerFeePaise(): int
    {
        return (int) $this->price_paise - Money::percent((int) $this->price_paise, (int) $this->commission_percent);
    }

    public function hasRevisionsLeft(): bool
    {
        return $this->revisions_used < (int) $this->revisions;
    }

    /** @return array<int, string> what should happen before work starts */
    public function missingToStart(): array
    {
        $advance = $this->advancePaise() - $this->paidPaise();

        return array_values(array_filter([
            $this->designer_id ? null : 'no designer is assigned',
            $advance > 0 ? 'the advance is short by '.Money::format($advance) : null,
        ]));
    }

    /** @return array<int, string> what should happen before the files are released */
    public function missingToDeliver(): array
    {
        return array_values(array_filter([
            $this->filesOf(RequestFileKind::Final)->isEmpty() ? 'there are no final files' : null,
            $this->balancePaise() > 0 ? Money::format($this->balancePaise()).' is still to be paid' : null,
        ]));
    }
}
