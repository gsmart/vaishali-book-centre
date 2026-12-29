<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

/** The owner manages every account. Staff with the People area manage customers and designers, never the team. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::People);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $account): bool
    {
        return $this->viewAny($user) && in_array($account->role, self::assignableRoles($user), true);
    }

    /** Nobody can suspend themselves, so there is always an owner who can log in. */
    public function suspend(User $user, User $account): bool
    {
        return $this->update($user, $account) && ! $user->is($account);
    }

    /**
     * Kinds of account this person may create and edit.
     *
     * @return array<int, Role>
     */
    public static function assignableRoles(User $user): array
    {
        return $user->isAdmin() ? Role::cases() : [Role::Designer, Role::Jeweller];
    }
}
