<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;

class CouponPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->isStaff();
    }

    public function create(User $u): bool
    {
        return $u->isStaff();
    }

    public function update(User $u, Coupon $c): bool
    {
        return $u->isStaff();
    }
}
