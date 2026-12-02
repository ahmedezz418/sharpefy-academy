<?php
namespace App\Policies;
use App\Models\{MakeupRequest,User};
class MakeupRequestPolicy
{
    public function update(User $user,MakeupRequest $request): bool { return $user->isApproved() && $user->staffCan('teaching.manage'); }
    public function view(User $user,MakeupRequest $request): bool
    {
        return $user->isApproved() && ($this->update($user,$request) || ($user->hasRole('student') && $request->student_id===$user->id)
            || ($user->hasRole('guardian') && $user->children()->whereKey($request->student_id)->exists())
            || ($user->hasRole('teacher') && $request->session->cohort->teacher_id===$user->id));
    }
}
