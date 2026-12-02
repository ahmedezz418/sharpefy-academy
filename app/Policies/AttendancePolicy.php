<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function view(User $u, Attendance $a): bool
    {
        return $u->can('update', $a->session) || $u->id === $a->student_id || $u->children()->whereKey($a->student_id)->exists();
    }

    public function update(User $u, Attendance $a): bool
    {
        return $u->can('update', $a->session);
    }
}
