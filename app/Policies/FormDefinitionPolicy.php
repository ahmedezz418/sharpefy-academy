<?php

namespace App\Policies;

use App\Models\FormDefinition;
use App\Models\User;

class FormDefinitionPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->isStaff();
    }

    public function create(User $u): bool
    {
        return $u->isStaff();
    }

    public function update(User $u, FormDefinition $m): bool
    {
        return $u->isStaff();
    }

    public function view(User $u, FormDefinition $m): bool
    {
        return $u->isStaff();
    }
}
