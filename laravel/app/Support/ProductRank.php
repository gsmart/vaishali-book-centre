<?php

namespace App\Support;

use DateTimeInterface;

/**
 * Decides which products are shown first: most sold + most recent, nudged by reviews.
 *
 *   score = log2(1 + sold) + age bonus + review bonus
 *
 * - Every doubling of sales is worth as much as being DAYS_PER_POINT days newer, so a
 *   best seller stays on top for a while but new products still get their turn.
 * - The review bonus runs from about -2 (all 1 star) to +2 (all 5 stars) and only
 *   approaches those once there are several reviews, so one review cannot decide it.
 *
 * Newness is measured from a fixed date rather than "today", so a score never goes
 * stale: it is stored in rank_score and only changes when sales or reviews change.
 */
class ProductRank
{
    private const DAYS_PER_POINT = 30;

    private const PRECISION = 1000;

    public static function score(int $sold, DateTimeInterface $created, float $averageRating = 0, int $reviews = 0): int
    {
        $popularity = log(1 + max(0, $sold), 2);
        $recency = $created->getTimestamp() / 86400 / self::DAYS_PER_POINT;
        $rating = $reviews > 0 ? ($averageRating - 3) * $reviews / ($reviews + 5) : 0;

        return max(0, (int) round(($popularity + $recency + $rating) * self::PRECISION));
    }
}
