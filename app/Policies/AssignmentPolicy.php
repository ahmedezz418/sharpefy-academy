<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;
use App\Services\LearningAccess;

class AssignmentPolicy
{
    public function update(User $u, Assignment $a): bool
    {
        return app(LearningAccess::class)->cohort($u, $a->cohort);
    }

    public function view(User $u, Assignment $a): bool
    {
        return $this->update($u, $a) || ($u->hasRole('student') && (! $a->student_id || $a->student_id === $u->id)
            && app(LearningAccess::class)->seats($u)->where('cohort_id', $a->cohort_id)->exists());
    }
}
