<?php

namespace App\Policies;

use App\Models\User;

class MeetingEventPolicy
{
    public function viewAny(User $u): bool
    {
        return false;
    }

    public function view(User $u): bool
    {
        return false;
    }
}
