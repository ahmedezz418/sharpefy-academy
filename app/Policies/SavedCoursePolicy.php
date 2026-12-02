<?php

namespace App\Policies;

use App\Models\{User, SavedCourse};

class SavedCoursePolicy
{
    public function viewAny(User $u): bool { return $u->isApproved() && $u->hasRole('student'); }
    public function create(User $u): bool { return $this->viewAny($u); }
    public function delete(User $u, SavedCourse $s): bool { return $this->viewAny($u) && $s->student_id === $u->id; }
}
