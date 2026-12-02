<?php

namespace App\Policies;

use App\Models\ExamAttempt;
use App\Models\User;

class ExamAttemptPolicy
{
    public function view(User $user, ExamAttempt $attempt): bool
    {
        return $user->isApproved() && ($user->can('update', $attempt->exam) ||
            ($user->hasRole('student') && $attempt->student_id === $user->id) ||
            ($user->hasRole('guardian') && $user->children()->whereKey($attempt->student_id)->exists()));
    }
}
