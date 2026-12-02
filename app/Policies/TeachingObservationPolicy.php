<?php
namespace App\Policies;
use App\Models\{TeachingObservation,User};
class TeachingObservationPolicy
{
    public function view(User $user,TeachingObservation $observation): bool
    {
        return $user->isApproved() && ($user->staffCan('teaching.manage') || ($user->hasRole('teacher') && in_array($user->id,[$observation->session->cohort->teacher_id,$observation->session->substitute_teacher_id],true)));
    }
}
