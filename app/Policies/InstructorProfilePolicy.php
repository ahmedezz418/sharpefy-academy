<?php

namespace App\Policies;

use App\Models\InstructorProfile;
use App\Models\User;

class InstructorProfilePolicy
{
    public function create(User $u): bool { return $u->isApproved() && ! $u->isChild() && $u->hasRole('teacher') && ! session()->has('impersonator_id'); }
    public function update(User $u, InstructorProfile $p): bool { return $this->create($u) && $p->user_id === $u->id; }
    public function viewAny(User $u): bool { return $u->isApproved() && $u->isStaff(); }
    public function moderate(User $u, InstructorProfile $p): bool { return $this->viewAny($u) && ! session()->has('impersonator_id'); }
}
