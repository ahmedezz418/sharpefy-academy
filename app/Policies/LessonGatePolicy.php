<?php
namespace App\Policies;
use App\Models\{LessonGate,User};
class LessonGatePolicy
{
    public function update(User $user,LessonGate $gate): bool { return app(\App\Services\LearningAccess::class)->manages($user,$gate->lesson->program); }
}
