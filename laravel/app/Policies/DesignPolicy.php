<?php

namespace App\Policies;

use App\Enums\DesignStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Design;
use App\Models\User;

/**
 * Owner and staff with the Designs area: everything, including approve/reject.
 * Designer: only their own designs, edit only while draft or rejected,
 * can submit for review once their profile is approved, can never approve.
 * Everyone else: no access to the design admin.
 */
class DesignPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manages($user) || $user->hasRole(Role::Designer);
    }

    public function view(User $user, Design $design): bool
    {
        return $this->manages($user) || $this->owns($user, $design);
    }

    public function create(User $user): bool
    {
        return $this->manages($user) || $user->hasRole(Role::Designer);
    }

    public function update(User $user, Design $design): bool
    {
        if ($this->manages($user)) {
            return true;
        }

        return $this->owns($user, $design) && $design->status->editableByDesigner();
    }

    public function delete(User $user, Design $design): bool
    {
        if ($this->manages($user)) {
            return true;
        }

        // TODO(commerce): block deleting designs that have sales once orders exist.
        return $this->owns($user, $design) && $design->status === DesignStatus::Draft;
    }

    public function submit(User $user, Design $design): bool
    {
        return $this->owns($user, $design) && $design->status->editableByDesigner() && (bool) $user->designerProfile?->isPublished();
    }

    public function review(User $user, Design $design): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->hasPermission(Permission::Designs);
    }

    private function owns(User $user, Design $design): bool
    {
        return $user->role === Role::Designer && $design->designer_id === $user->id;
    }
}
