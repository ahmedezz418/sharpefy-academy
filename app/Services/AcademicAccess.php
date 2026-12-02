<?php

namespace App\Services;

use App\Models\{Enrollment, User};

class AcademicAccess
{
    public function enrollments(User $actor)
    {
        $q = Enrollment::query()->whereHas('student');
        if (! $actor->isApproved()) return $q->whereRaw('1=0');
        if ($actor->staffCan('teaching.manage')) return $q;
        if ($actor->hasRole('teacher')) return $q->whereHas('cohort', fn ($c) => $c->where('teacher_id', $actor->id));
        if ($actor->hasRole('student')) return $q->where('student_id', $actor->id);
        if ($actor->hasRole('guardian')) return $q->whereIn('student_id', $actor->children()->select('id'));
        return $q->whereRaw('1=0');
    }

    public function read(User $actor, Enrollment $enrollment): bool
    {
        return $this->enrollments($actor)->whereKey($enrollment->id)->exists();
    }

    public function manage(User $actor, Enrollment $enrollment): bool
    {
        return $actor->isApproved() && ($actor->staffCan('teaching.manage') ||
            ($actor->hasRole('teacher') && $enrollment->cohort->teacher_id === $actor->id));
    }
}
