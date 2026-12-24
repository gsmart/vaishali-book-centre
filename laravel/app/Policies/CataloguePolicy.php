<?php

namespace App\Policies;

use App\Models\Catalogue;
use App\Models\User;

/** Only the owner manages catalogues. */
class CataloguePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Catalogue $catalogue): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Catalogue $catalogue): bool
    {
        return $user->isAdmin();
    }
}
