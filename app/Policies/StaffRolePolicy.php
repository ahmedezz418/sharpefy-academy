<?php

namespace App\Policies;

use App\Models\User;

class StaffRolePolicy
{
    public function manage(User $u): bool { return $u->isApproved() && ! $u->isChild() && $u->hasRole('super_admin'); }
}
