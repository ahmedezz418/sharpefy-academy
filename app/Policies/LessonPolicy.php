<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use App\Services\LearningAccess;

class LessonPolicy
{
    public function update(User $user, Lesson $lesson): bool
    {
        return app(LearningAccess::class)->manages($user, $lesson->program);
    }

    public function view(User $user, Lesson $lesson): bool
    {
        return $this->update($user, $lesson) || ($lesson->status === 'published' && app(LearningAccess::class)->active($user, $lesson->program) && !app(\App\Services\LessonProgression::class)->reasons($lesson,$user));
    }
}
