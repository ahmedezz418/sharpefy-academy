<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $u): bool { return $u->isApproved() && $u->isStaff(); }
    public function create(User $u): bool { return $this->viewAny($u); }
    public function update(User $u, Category $c): bool { return $this->viewAny($u); }
    public function delete(User $u, Category $c): bool { return $this->viewAny($u); }
}
