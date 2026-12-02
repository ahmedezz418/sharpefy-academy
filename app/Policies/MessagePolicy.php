<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function view(User $u, Message $m): bool
    {
        return $m->user_id === $u->id;
    }

    public function update(User $u, Message $m): bool
    {
        return $m->user_id === $u->id;
    }
}
