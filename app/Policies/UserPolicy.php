<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isStaff();
    }

    /** Approve, reject, suspend and reactivate. Only a super admin touches staff. */
    public function manage(User $actor, User $target): bool
    {
        if (! $actor->isStaff() || $actor->is($target)) {
            return false;
        }

        return $target->isStaff() ? $actor->hasRole(Role::SuperAdmin->value) : true;
    }

    public function createTeacher(User $actor): bool
    {
        return $actor->isStaff();
    }

    public function impersonate(User $actor, User $target): bool
    {
        return $actor->hasRole(Role::SuperAdmin->value)
            && ! $actor->is($target)
            && ! $target->hasRole(Role::SuperAdmin->value);
    }
}
