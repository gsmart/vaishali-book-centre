<?php

namespace App\Models;

use App\Services\Library;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** What a customer may read or see, and until when. Only App\Services\Orders and AccessGrants change it. */
class AccessGrant extends Model
{
    protected static function booted(): void
    {
        // The library remembers access for the rest of the request.
        static::saved(fn () => app()->forgetInstance(Library::class));
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Works right now. */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function isCurrent(): bool
    {
        return ! $this->revoked_at && $this->starts_at->lte(now()) && $this->ends_at->gt(now());
    }

    public function state(): string
    {
        return match (true) {
            (bool) $this->revoked_at => 'Stopped',
            $this->ends_at->isPast() => 'Expired',
            $this->starts_at->isFuture() => 'Starts later',
            default => 'Active',
        };
    }
}
