<?php

namespace App\Policies;

use App\Models\ConsentRecord;
use App\Models\User;

class ConsentRecordPolicy
{
    public function view(User $u, ConsentRecord $m): bool
    {
        return $m->user_id === $u->id;
    }

    public function update(User $u, ConsentRecord $m): bool
    {
        return $m->user_id === $u->id;
    }
}
