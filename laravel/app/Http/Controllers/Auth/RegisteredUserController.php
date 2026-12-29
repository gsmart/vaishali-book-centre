<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginArea;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    use RespondsToPopup;

    /**
     * Display the registration view.
     */
    public function create(LoginArea $area): View|RedirectResponse
    {
        if (! $area->isOpenForRegistration()) {
            return redirect()->route($area->routeName())->with('status', 'Registration is closed right now. Please call '.config('vbc.phone').'.');
        }

        return view('auth.register', ['area' => $area]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge(['role' => $request->input('role') ?: Role::Jeweller->value]);
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // Only the kinds open for registration. Not Rule::enum()->only(): with an empty list that allows every role.
            'role' => ['required', Rule::in(array_column(Role::selfRegistrable(), 'value'))],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->enum('role', Role::class),
        ]);

        event(new Registered($user));

        Auth::login($user);

        if ($request->expectsJson()) {
            return $this->popupResponse($request);
        }

        return redirect(route('dashboard', absolute: false));
    }
}
