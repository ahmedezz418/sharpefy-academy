<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;
use App\Services\LearningAccess;

class ProgramPolicy
{
    public function create(User $user): bool
    {
        return $user->isApproved() && ! $user->isChild() && ($user->staffCan('courses.manage') || $user->hasRole('teacher'));
    }

    public function view(User $user, Program $program): bool
    {
        if ($program->builder_managed && $user->hasRole('teacher') && $program->created_by === $user->id) return $user->isApproved();
        return app(LearningAccess::class)->manages($user, $program);
    }

    public function update(User $user, Program $program): bool
    {
        if ($user->hasRole('teacher') && $program->builder_managed) return $user->isApproved() && $program->created_by === $user->id && $program->state === \App\Enums\ProgramState::Draft;
        return $this->view($user, $program);
    }

    public function publish(User $user, Program $program): bool
    {
        return $user->staffCan('courses.manage');
    }

    public function submit(User $user, Program $program): bool { return $this->update($user, $program); }

    public function joinWaitlist(User $user, Program $program): bool
    {
        return $user->isApproved() && ! $user->isChild() && $user->hasAnyRole(['student', 'guardian'])
            && ($program->state->isListed() || ($program->state === \App\Enums\ProgramState::Approved && $program->waitlist_only));
    }
}
