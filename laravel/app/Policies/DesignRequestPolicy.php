<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\DesignRequest;
use App\Models\User;

/** The owner and staff with the Design requests area manage them. A designer sees the job given to them, without the customer. */
class DesignRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->create($user) || $user->hasRole(Role::Designer);
    }

    /** Also decides about everything a customer or price is visible in. */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::Requests);
    }

    public function manage(User $user, DesignRequest $request): bool
    {
        return $this->create($user);
    }

    /** Open it, write about it and add work. */
    public function view(User $user, DesignRequest $request): bool
    {
        return $this->create($user) || $this->isDesigner($user, $request);
    }

    /** Only for mistakes and spam: everything else is cancelled, so the history stays. */
    public function delete(User $user, DesignRequest $request): bool
    {
        return $user->isAdmin()
            && ($request->is_test || (in_array($request->status, [RequestStatus::New, RequestStatus::Cancelled], true) && ! $request->accepted_at && $request->payments()->doesntExist()));
    }

    private function isDesigner(User $user, DesignRequest $request): bool
    {
        return $user->role === Role::Designer && $request->designer_id !== null && $request->designer_id === $user->designerProfile?->id;
    }
}
