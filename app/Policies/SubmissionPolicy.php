<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function update(User $u, Submission $s): bool
    {
        return $u->can('update', $s->assignment);
    }

    public function view(User $u, Submission $s): bool
    {
        return $this->update($u, $s) || ($u->id === $s->student_id && $u->can('view', $s->assignment));
    }
}
