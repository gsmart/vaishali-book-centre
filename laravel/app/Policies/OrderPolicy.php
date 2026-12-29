<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

/** Customers see their own orders; the owner and staff with the Orders area manage all of them. */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::Sales);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission(Permission::Sales);
    }

    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }
}
