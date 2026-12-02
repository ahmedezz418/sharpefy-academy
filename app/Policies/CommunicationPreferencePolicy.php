<?php

namespace App\Policies;

use App\Models\CommunicationPreference;
use App\Models\User;

class CommunicationPreferencePolicy
{
    public function view(User $u, CommunicationPreference $m): bool
    {
        return $m->user_id === $u->id;
    }

    public function update(User $u, CommunicationPreference $m): bool
    {
        return $m->user_id === $u->id;
    }
}
