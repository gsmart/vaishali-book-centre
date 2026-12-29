<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Box;
use App\Models\User;

/** The owner and staff with the Boxes area. */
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
        return $user->hasPermission(Permission::Boxes);
    }
}
