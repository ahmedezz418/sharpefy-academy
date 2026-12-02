<?php

namespace App\Policies;

use App\Models\PrivacyRequest;
use App\Models\User;

class PrivacyRequestPolicy
{
    public function view(User $user, PrivacyRequest $request): bool
    {
        $subject = User::find($request->subject_id);

        return ! $user->isChild() && $user->id === $request->user_id && $subject
            && ($user->id === $subject->id || ($user->hasRole('guardian') && $subject->guardian_id === $user->id));
    }

    public function create(User $user): bool
    {
        return ! $user->isChild();
    }

    public function review(User $user, PrivacyRequest $request): bool
    {
        return $user->isStaff() && $user->isApproved() && $request->kind === 'deletion';
    }
}
