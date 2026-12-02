<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\LessonProgress;
use App\Models\Program;
use App\Models\User;

class CourseEligibility
{
    public function certificate(Program $program, User $student): bool
    {
        $rule = $program->extras['certificate_rule'] ?? null;
        if (! $rule) return true; // Existing manual attestation stays the default.
        $keys = collect(app(ContentService::class)->rows($program, $student))->pluck('key');
        $done = LessonProgress::where('program_id', $program->id)->where('student_id', $student->id)->whereNotNull('completed_at')->whereIn('lesson_key', $keys)->count();
        if ($keys->isEmpty() || $done * 100 / $keys->count() < $rule['completion_percent']) return false;
        if ($rule['assignments_accepted']) {
            return ! Assignment::whereHas('cohort.enrollments', fn ($q) => $q->where('student_id', $student->id)->whereIn('status', ['active', 'completed']))
                ->whereHas('cohort', fn ($q) => $q->where('program_id', $program->id))
                ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
                ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id)->where('status', 'accepted'))->exists();
        }
        return true;
    }
}
