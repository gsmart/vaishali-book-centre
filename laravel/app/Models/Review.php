<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A signed-in visitor's review. approved_at is not fillable: only the owner publishes reviews. */
#[Fillable(['user_id', 'rating', 'comment'])]
class Review extends Model
{
    protected static function booted(): void
    {
        // Ratings count towards the product's rank.
        $rerank = fn (Review $review) => $review->reviewable?->save();
        static::saved($rerank);
        static::deleted($rerank);
    }

    protected function casts(): array
    {
        return ['rating' => 'integer', 'approved_at' => 'datetime'];
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
