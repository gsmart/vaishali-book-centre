<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Box;
use App\Models\User;

/** Owner and box manager manage boxes. Nobody else. */
class BoxPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, Box $box): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, Box $box): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::BoxManager);
    }
}
