<?php

namespace App\Policies;

use App\Models\TranslationDraft;
use App\Models\User;

class TranslationDraftPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->isStaff();
    }

    public function create(User $u): bool
    {
        return $u->isStaff();
    }

    public function update(User $u, TranslationDraft $d): bool
    {
        return $u->isStaff();
    }
}
