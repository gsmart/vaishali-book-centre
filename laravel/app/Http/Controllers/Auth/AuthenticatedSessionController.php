<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginArea;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    use RespondsToPopup;

    /**
     * Display the login view.
     */
    public function create(LoginArea $area): View
    {
        return view('auth.login', ['area' => $area]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, LoginArea $area): RedirectResponse|JsonResponse
    {
        $request->authenticate($area);

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return $this->popupResponse($request);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
