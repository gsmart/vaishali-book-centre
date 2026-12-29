<?php

namespace App\Http\Middleware;

use App\Enums\Feature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('feature:ai_videos'). Shows "coming soon" or "not found" while the feature is not open. */
class EnsureFeatureIsOpen
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $feature = Feature::from($feature);

        if ($feature->isOpen()) {
            return $next($request);
        }

        abort_unless($feature->isListed() && $request->isMethod('GET'), 404);

        return response()->view('site.coming-soon', ['title' => $feature->label()]);
    }
}
