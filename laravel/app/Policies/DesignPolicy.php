<?php

namespace App\Policies;

use App\Enums\DesignStatus;
use App\Enums\Role;
use App\Models\Design;
use App\Models\User;

/**
 * Owner: everything, including approve/reject.
 * Designer: only their own designs, edit only while draft or rejected,
 * can submit for review, can never approve.
 * Box manager and jeweller: no access to the design admin.
 */
class DesignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Designer);
    }

    public function view(User $user, Design $design): bool
    {
        return $user->isAdmin() || $this->owns($user, $design);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Designer);
    }

    public function update(User $user, Design $design): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->owns($user, $design) && $design->status->editableByDesigner();
    }

    public function delete(User $user, Design $design): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // TODO(commerce): block deleting designs that have sales once orders exist.
        return $this->owns($user, $design) && $design->status === DesignStatus::Draft;
    }

    public function submit(User $user, Design $design): bool
    {
        return $this->owns($user, $design) && $design->status->editableByDesigner();
    }

    public function review(User $user, Design $design): bool
    {
        return $user->isAdmin();
    }

    private function owns(User $user, Design $design): bool
    {
        return $user->role === Role::Designer && $design->designer_id === $user->id;
    }
}
