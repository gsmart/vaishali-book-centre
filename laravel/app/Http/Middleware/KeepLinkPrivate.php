<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** For pages opened with a secret link: not in search engines, not stored, and not told to other sites. */
class KeepLinkPrivate
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add([
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'same-origin',
            'Cache-Control' => 'private, no-store',
        ]);

        return $response;
    }
}
