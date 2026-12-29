<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Enums\LoginArea;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Logs a suspended account out on its next click, also when it was remembered. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            $area = LoginArea::for($request->user()->role);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($area->routeName())->withErrors(['email' => AccountStatus::suspendedMessage()]);
        }

        return $next($request);
    }
}
