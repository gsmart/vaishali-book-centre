<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Enquiry;
use App\Models\User;

/** Visitors create enquiries through the public form; only owner and box manager see them. */
class EnquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    public function view(User $user, Enquiry $enquiry): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, Enquiry $enquiry): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, Enquiry $enquiry): bool
    {
        return $user->isAdmin();
    }

    private function manages(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::BoxManager);
    }
}
