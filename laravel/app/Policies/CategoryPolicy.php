<?php

namespace App\Policies;

use App\Enums\CategoryType;
use App\Enums\Permission;
use App\Models\Category;
use App\Models\User;

/**
 * The owner manages all categories. Staff manage the ones of their areas:
 * Boxes for box categories, Designs for design categories, Catalogues for digital collections.
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::Boxes, Permission::Designs, Permission::Catalogues);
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
            CategoryType::Design => $user->hasPermission(Permission::Designs),
            CategoryType::Box => $user->hasPermission(Permission::Boxes),
            CategoryType::Title => $user->hasPermission(Permission::Catalogues),
        };
    }
}
