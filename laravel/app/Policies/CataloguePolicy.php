<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Catalogue;
use App\Models\User;

/** The owner and staff with the Catalogue area. */
class CataloguePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }

    public function update(User $user, Catalogue $catalogue): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }

    public function delete(User $user, Catalogue $catalogue): bool
    {
        return $user->hasPermission(Permission::Catalogues);
    }
}
