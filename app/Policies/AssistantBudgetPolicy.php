<?php

namespace App\Policies;

use App\Models\AssistantBudget;
use App\Models\User;

class AssistantBudgetPolicy
{
    public function view(User $user, AssistantBudget $budget): bool
    {
        return false; // Internal accounting; never an assistant tool or a browser response.
    }

    public function update(User $user, AssistantBudget $budget): bool
    {
        return false;
    }
}
