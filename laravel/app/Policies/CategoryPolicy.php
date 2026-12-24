<?php

namespace App\Policies;

use App\Enums\CategoryType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\User;

/**
 * Owner manages both catalogues' categories.
 * Box manager manages box categories only.
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::BoxManager);
    }

    public function create(User $user, ?CategoryType $type = null): bool
    {
        return $this->canManageType($user, $type ?? CategoryType::Box);
    }

    public function update(User $user, Category $category): bool
    {
        return $this->canManageType($user, $category->type);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->canManageType($user, $category->type);
    }

    public function canManageType(User $user, CategoryType $type): bool
    {
        return match ($type) {
            CategoryType::Design => $user->isAdmin(),
            CategoryType::Box => $user->hasRole(Role::Admin, Role::BoxManager),
        };
    }
}
