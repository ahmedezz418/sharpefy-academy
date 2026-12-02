<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;
use App\Services\LearningAccess;

class ExamPolicy
{
    public function create(User $user): bool
    {
        return $user->isApproved() && $user->hasAnyRole(['admin', 'super_admin', 'teacher']);
    }

    public function update(User $user, Exam $exam): bool
    {
        return $user->isApproved() && ($user->hasAnyRole(['admin', 'super_admin']) ||
            ($user->hasRole('teacher') && $exam->cohort->teacher_id === $user->id));
    }

    public function view(User $user, Exam $exam): bool
    {
        if ($this->update($user, $exam)) return true;
        if (! $user->isApproved()) return false;
        if ($user->hasRole('guardian')) {
            return $exam->attempts()->whereIn('student_id', $user->children()->select('id'))->exists();
        }
        return $user->hasRole('student') && ($exam->attempts()->where('student_id', $user->id)->exists() ||
            ($exam->status === 'open' && app(LearningAccess::class)->seats($user)->where('cohort_id', $exam->cohort_id)->exists()));
    }
}
