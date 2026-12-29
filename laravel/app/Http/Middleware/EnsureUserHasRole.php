<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:admin')
 *
 * This is a coarse gate for owner-only sections; areas staff can have use
 * EnsureUserHasPermission. Record-level
 * rules (for example "a designer may only edit their own designs") live
 * in the policies under app/Policies.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        abort_unless($user && $user->hasRole(...$allowed), 403);

        return $next($request);
    }
}
