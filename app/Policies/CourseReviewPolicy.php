<?php

namespace App\Policies;

use App\Models\{User, Program, CourseReview, Enrollment};

class CourseReviewPolicy
{
    public function create(User $u, Program $p): bool
    {
        // Children can learn, but cannot publish identifying reviews or personal prose.
        return $u->isApproved() && $u->hasRole('student') && ! $u->isChild() &&
            Enrollment::where('student_id', $u->id)->whereIn('status', ['active', 'completed'])->whereHas('cohort', fn ($q) => $q->where('program_id', $p->id))->exists();
    }
    public function viewAny(User $u): bool { return $u->isApproved() && $u->staffCan('reviews.manage'); }
    public function moderate(User $u, CourseReview $r): bool { return $this->viewAny($u); }
}
