<?php

namespace App\Policies;

use App\Models\FormSubmission;
use App\Models\User;

class FormSubmissionPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->isStaff();
    }

    public function create(User $u): bool
    {
        return $u->isStaff();
    }

    public function update(User $u, FormSubmission $m): bool
    {
        return $u->isStaff();
    }

    public function view(User $u, FormSubmission $m): bool
    {
        return $u->isStaff() || $m->user_id === $u->id;
    }
}
