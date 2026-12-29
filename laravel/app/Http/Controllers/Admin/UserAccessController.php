<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStatusRequest;
use App\Models\User;
use App\Services\Accounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Helps someone who is stuck, or stops an account. */
class UserAccessController extends Controller
{
    public function __construct(private readonly Accounts $accounts) {}

    public function link(User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        return back()->with('password_link', $this->accounts->passwordLink($user));
    }

    public function status(UserStatusRequest $request, User $user): RedirectResponse
    {
        $status = $request->enum('status', AccountStatus::class);
        $this->accounts->changeStatus($user, $status, $request->validated('note'));

        return back()->with('status', $status === AccountStatus::Active ? 'Account reactivated.' : 'Account suspended. They cannot log in any more.');
    }
}
