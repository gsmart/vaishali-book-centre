<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\DigitalTitle;
use App\Models\User;

/** The owner and staff with the Catalogue area. Who may read a title is decided by App\Services\Library. */
class DigitalTitlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }

    public function update(User $user, DigitalTitle $title): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }

    /** A title somebody ordered is kept; it can be hidden instead. */
    public function delete(User $user, DigitalTitle $title): bool
    {
        return $user->hasPermission(Permission::Catalogues) && ! $title->orders()->exists();
    }
}
