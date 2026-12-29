<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Enquiry;
use App\Models\User;

/** Visitors create enquiries through the public form; only the owner and staff with the Enquiries area see them. */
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
        return $user->hasPermission(Permission::Enquiries);
    }
}
