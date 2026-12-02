<?php

namespace App\Policies;

use App\Models\{User, CourseQuestion, Program};
use App\Services\LearningAccess;

class CourseQuestionPolicy
{
    public function create(User $u, Program $p): bool { return $u->hasRole('student') && app(LearningAccess::class)->active($u, $p); }
    public function view(User $u, CourseQuestion $q): bool { return ($u->id === $q->student_id && $this->create($u, $q->program)) || $this->answer($u, $q); }
    public function answer(User $u, CourseQuestion $q): bool { return $u->isApproved() && ($u->staffCan('questions.manage') || ($u->hasRole('teacher') && $q->program->cohorts()->where('teacher_id', $u->id)->exists())); }
}
