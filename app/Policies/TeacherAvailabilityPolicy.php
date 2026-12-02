<?php
namespace App\Policies;
use App\Models\{TeacherAvailability,User};
class TeacherAvailabilityPolicy
{
    public function update(User $user,TeacherAvailability $slot): bool { return $user->isApproved() && ($user->staffCan('teaching.manage') || ($user->hasRole('teacher') && $slot->teacher_id===$user->id)); }
    public function view(User $user,TeacherAvailability $slot): bool { return $this->update($user,$slot); }
}
