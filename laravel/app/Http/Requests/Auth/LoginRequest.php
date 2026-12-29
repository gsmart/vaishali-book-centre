<?php

namespace App\Http\Requests\Auth;

use App\Enums\AccountStatus;
use App\Enums\LoginArea;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * The resolved rate limiting throttle key.
     */
    protected ?string $throttleKey = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials for one of the login pages.
     *
     * @throws ValidationException
     */
    public function authenticate(LoginArea $area): void
    {
        $this->ensureIsNotRateLimited();

        // Runs only when the password is right, so it tells strangers nothing about an account.
        $isRightPage = function (User $user) use ($area): bool {
            $own = LoginArea::for($user->role);

            if ($own !== $area) {
                throw ValidationException::withMessages(['email' => $own->wrongPageMessage()]);
            }

            return true;
        };

        if (! Auth::attemptWhen($this->only('email', 'password'), $isRightPage, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        if (Auth::user()->isSuspended()) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages(['email' => AccountStatus::suspendedMessage()]);
        }
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        if ($this->throttleKey !== null) {
            return $this->throttleKey;
        }

        $email = $this->input('email');

        $user = is_string($email) && $email !== ''
            ? Auth::getProvider()->retrieveByCredentials(['email' => $email])
            : null;

        return $this->throttleKey = $user
            ? 'user:'.$user->getAuthIdentifier().'|'.$this->ip()
            : Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
