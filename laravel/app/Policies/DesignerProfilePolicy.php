<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\ProfileStatus;
use App\Enums\Role;
use App\Models\DesignerProfile;
use App\Models\User;

/** The owner and staff with the Designs area see and edit every profile; a designer only their own. */
class DesignerProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manages($user) || $user->hasRole(Role::Designer);
    }

    public function view(User $user, DesignerProfile $profile): bool
    {
        return $this->manages($user) || $this->owns($user, $profile);
    }

    public function update(User $user, DesignerProfile $profile): bool
    {
        return $this->manages($user) || ($this->owns($user, $profile) && $profile->status->editableByDesigner());
    }

    public function submit(User $user, DesignerProfile $profile): bool
    {
        return $this->owns($user, $profile) && $profile->status->canBeSubmitted();
    }

    public function withdraw(User $user, DesignerProfile $profile): bool
    {
        return $this->owns($user, $profile) && $profile->status === ProfileStatus::Waiting;
    }

    public function review(User $user, DesignerProfile $profile): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->hasPermission(Permission::Designs);
    }

    private function owns(User $user, DesignerProfile $profile): bool
    {
        return $user->role === Role::Designer && $profile->user_id === $user->id;
    }
}
