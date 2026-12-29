<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Activity;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\Accounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** People: customers, designers and the team. */
class UserController extends Controller
{
    public function __construct(private readonly Accounts $accounts) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $group = in_array($request->query('group'), ['designers', 'team'], true) ? $request->query('group') : 'customers';
        abort_if($group === 'team' && ! $request->user()->isAdmin(), 403);

        $status = AccountStatus::tryFrom((string) $request->query('status'));
        $term = $request->string('q')->trim()->toString();

        $users = User::whereIn('role', Role::inGroup($group))
            ->when($group === 'designers', fn ($q) => $q->withCount('designs'))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->whereAny(['name', 'email', 'phone'], 'like', "%{$term}%"))
            ->latest()->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'group', 'status'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        $roles = UserPolicy::assignableRoles($request->user());
        $role = $request->enum('role', Role::class);

        return view('admin.users.form', [
            'user' => new User(['role' => in_array($role, $roles, true) ? $role : Role::Jeweller]),
            'roles' => $roles,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->accounts->create($request->accountData(), $request->user());

        return redirect()->route('admin.users.edit', $user)
            ->with('status', 'Account created. Send them the link below so they can choose a password.')
            ->with('password_link', $this->accounts->passwordLink($user));
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', [
            'user' => $user->load('creator'),
            'roles' => UserPolicy::assignableRoles($request->user()),
            'activities' => Activity::whereMorphedTo('subject', $user)->latest('id')->take(10)->get(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->accounts->update($user, $request->accountData(), $request->validated('note'));

        return back()->with('status', 'Account saved.');
    }
}
