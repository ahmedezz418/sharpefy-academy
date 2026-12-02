<?php

namespace App\Policies;

use App\Models\CourseUnit;
use App\Models\User;
use App\Services\LearningAccess;

class CourseUnitPolicy
{
    public function view(User $user, CourseUnit $unit): bool
    {
        return app(LearningAccess::class)->manages($user, $unit->program);
    }

    public function update(User $user, CourseUnit $unit): bool
    {
        return $this->view($user, $unit);
    }
}
