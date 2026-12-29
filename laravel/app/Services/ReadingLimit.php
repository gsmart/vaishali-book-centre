<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\DigitalTitle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Slows down anyone copying whole catalogues. The team decides what happens next; nobody is blocked for good. */
class ReadingLimit
{
    public function count(Request $request, DigitalTitle $title): void
    {
        $user = $request->user();
        $key = 'reader:'.($user ? "user:{$user->id}" : "ip:{$request->ip()}");

        if (RateLimiter::hit("{$key}:minute", 60) > config('vbc.reader.pages_per_minute')) {
            abort(429);
        }

        $today = RateLimiter::hit("{$key}:day", 86400);
        $most = config('vbc.reader.pages_per_day');

        if ($today === $most + 1) {
            Activity::record("Unusual reading: {$most} pages in one day, last in {$title->title}", $user, null, 'Visitor');
        }

        abort_if($today > $most, 429);
    }
}
