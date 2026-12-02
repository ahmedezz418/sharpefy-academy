<?php

namespace App\Policies;

use App\Models\LessonFile;
use App\Models\User;

class LessonFilePolicy
{
    public function view(User $user, LessonFile $file): bool
    {
        return $user->can('view', $file->lesson);
    }
}
