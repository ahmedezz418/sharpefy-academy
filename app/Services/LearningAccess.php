<?php

namespace App\Services;

use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;

class LearningAccess
{
    public function manages(User $user, Program $program): bool
    {
        if ($program->builder_managed && $user->hasRole('teacher') && $program->created_by === $user->id) return $user->isApproved();
        return $user->isApproved() && ($user->staffCan('courses.manage') || ($user->hasRole('teacher') &&
            $program->cohorts()->where('teacher_id', $user->id)->exists()));
    }

    public function student(User $actor, ?int $id = null): User
    {
        if ($actor->hasRole('student')) {
            abort_unless($id === null || $id === $actor->id, 403);

            return $actor;
        }
        abort_unless($actor->hasRole('guardian'), 403);

        return $actor->children()->whereKey($id)->firstOrFail();
    }

    public function active(User $student, Program $program): bool
    {
        if($program->programme_type&&!app(AcademyLaunch::class)->programmeOpen($program))return false;
        if(app(ProgrammeSales::class)->courses($student)->whereKey($program->id)->exists())return true;
        return app(BundleMemberships::class)->courses($student)->whereKey($program->id)->exists() || $this->seats($student)->whereHas('cohort', fn ($q) => $q->where('program_id', $program->id))->exists();
    }

    public function cohort(User $user, Cohort $cohort): bool
    {
        return $user->isApproved() && ($user->staffCan('teaching.manage') || ($user->hasRole('teacher') && $cohort->teacher_id === $user->id));
    }

    public function seats(User $student)
    {
        return Enrollment::where('student_id', $student->id)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('access_expires_at')->orWhere('access_expires_at', '>', now()))
            ->when(! $student->isApproved() || ! $student->hasRole('student'), fn ($q) => $q->whereRaw('1 = 0'))
            ->whereHas('cohort', fn ($q) => $q->whereIn('status', ['planned', 'started']));
    }

    public function canJoin(User $student, \App\Models\ClassSession $session): bool
    {
        if(!$student->isApproved() || !$student->hasRole('student')) return false;
        if(!in_array($session->cohort->status,['planned','started','closed'],true)) return false;
        if($this->seats($student)->where('cohort_id',$session->cohort_id)->exists()) return true;
        return Enrollment::where('student_id',$student->id)->where('cohort_id',$session->cohort_id)->whereIn('status',['active','completed'])->exists()
            && \App\Models\MakeupRequest::where('replacement_session_id',$session->id)->where('student_id',$student->id)->where('status','approved')->exists();
    }

    public function participants(\App\Models\ClassSession $session)
    {
        return $session->cohort->enrollments()->with('student:id,name,status')
            ->whereIn('status',['active','completed'])->get()
            ->filter(fn($seat)=>$seat->student && $this->canJoin($seat->student,$session));
    }
}
