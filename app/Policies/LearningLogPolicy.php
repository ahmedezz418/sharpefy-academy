<?php

namespace App\Policies;

use App\Models\LearningLog;
use App\Models\User;

class LearningLogPolicy
{
    public function view(User $u, LearningLog $l): bool
    {
        return $u->can('update', $l->session) || $u->id === $l->student_id || $u->children()->whereKey($l->student_id)->exists();
    }

    public function update(User $u, LearningLog $l): bool
    {
        return $u->can('update', $l->session);
    }
}
