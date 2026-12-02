<?php

namespace App\Policies;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\LearningAccess;

class ClassSessionPolicy
{
    public function update(User $u, ClassSession $s): bool
    {
        return app(LearningAccess::class)->cohort($u, $s->cohort) || ($u->isApproved() && $u->hasRole('teacher') && $s->substitute_teacher_id === $u->id);
    }

    public function view(User $u, ClassSession $s): bool
    {
        return $this->update($u, $s) || app(LearningAccess::class)->canJoin($u,$s);
    }
}
