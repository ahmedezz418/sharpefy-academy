<?php

namespace App\Policies;

use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $u): bool { return $u->staffCan('audit.view'); }
}
