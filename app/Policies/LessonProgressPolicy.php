<?php

namespace App\Policies;

use App\Models\LessonProgress;
use App\Models\User;

class LessonProgressPolicy
{
    public function view(User $user, LessonProgress $progress): bool
    {
        return $user->id === $progress->student_id || $user->children()->whereKey($progress->student_id)->exists();
    }
}
