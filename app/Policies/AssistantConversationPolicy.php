<?php

namespace App\Policies;

use App\Models\AssistantConversation;
use App\Models\User;

class AssistantConversationPolicy
{
    public function create(User $user): bool
    {
        return $user->isApproved() && ! $user->isChild() && in_array($user->role, ['admin', 'super_admin', 'teacher', 'student', 'guardian']);
    }

    public function view(User $user, AssistantConversation $conversation): bool
    {
        return $this->create($user) && $conversation->user_id === $user->id && $conversation->role === $user->role;
    }

    public function update(User $user, AssistantConversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
