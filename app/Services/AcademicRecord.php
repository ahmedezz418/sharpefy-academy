<?php

namespace App\Services;

use App\Models\{AcademicReport, Assignment, Attendance, Enrollment, ExamAttempt, LearningLog, SkillObservation};
use Carbon\Carbon;

class AcademicRecord
{
    public function snapshot(Enrollment $enrollment, ?string $month = null): array
    {
        $enrollment->loadMissing('student', 'cohort.program');
        $localStart=$month?Carbon::parse($month.'-01',$enrollment->cohort->timezone ?? 'UTC')->startOfMonth():null;
        $from=$localStart?->copy()->utc();$until=$localStart?->copy()->addMonth()->utc();
        $date = fn ($q, $column) => $q->when($from, fn ($q) => $q->where($column, '>=', $column==='observed_on'?$month.'-01':$from)->where($column, '<', $column==='observed_on'?$localStart->copy()->addMonth()->toDateString():$until));
        $attendance = Attendance::where('student_id', $enrollment->student_id)
            ->whereHas('session', fn ($q) => $date($q->where('cohort_id', $enrollment->cohort_id)->where('status', '!=', 'cancelled')->where('ends_at','<=',now()), 'starts_at'))->get();
        $scheduled = $date($enrollment->cohort->sessions()->where('status', '!=', 'cancelled')->where('ends_at', '<=', now()), 'starts_at')->count();
        $observations = $date(SkillObservation::where('enrollment_id', $enrollment->id)->with('skill:id,name'), 'observed_on')
            ->orderBy('observed_on')->orderBy('id')->get()->map(fn ($o) => ['id' => $o->id, 'skill_id' => $o->academic_skill_id,
                'skill' => $o->skill->name, 'level' => $o->level, 'phase' => $o->phase, 'evidence' => $o->evidence, 'date' => $o->observed_on->toDateString()])->all();
        $exams = $date(ExamAttempt::where('student_id', $enrollment->student_id)->whereHas('exam', fn ($q) => $q->where('cohort_id', $enrollment->cohort_id))->with('exam:id,title,pass_percent'), 'submitted_at')
            ->orderByDesc('id')->get()->map(fn ($a) => ['id' => $a->id, 'exam_id' => $a->exam_id, 'title' => $a->exam->title,
                'score' => $a->score, 'max_score' => $a->max_score, 'percentage' => round(100 * $a->score / max(1, $a->max_score), 1),
                'passed' => $a->passed ?? (100 * $a->score / max(1, $a->max_score) >= $a->exam->pass_percent), 'attempt_number' => $a->attempt_number])->all();
        $work = $date(Assignment::where('cohort_id', $enrollment->cohort_id)->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $enrollment->student_id))
            ->with(['submissions' => fn ($q) => $q->where('student_id', $enrollment->student_id)]), 'created_at')
            ->orderByDesc('id')->get()->map(fn ($a) => ['id' => $a->id, 'title' => $a->title, 'due_at' => $a->due_at?->toIso8601String(),
                'status' => $a->submissions->first()?->status ?? 'pending', 'feedback' => $a->submissions->first()?->feedback])->all();
        $topics = $date(LearningLog::where('student_id', $enrollment->student_id)->whereHas('session', fn ($q) => $q->where('cohort_id', $enrollment->cohort_id)), 'created_at')
            ->orderBy('id')->get(['topic', 'task', 'review_date'])->toArray();
        return ['student_id' => $enrollment->student_id, 'student' => $enrollment->student->name, 'program' => $enrollment->cohort->program->title, 'cohort' => $enrollment->cohort->name,
            'program_id' => $enrollment->cohort->program_id, 'timezone' => $enrollment->cohort->timezone, 'period' => $month, 'scheduled' => $scheduled, 'attendance' => $attendance->countBy('status')->all(),
            'skills' => $observations, 'exams' => $exams, 'assignments' => $work, 'topics' => $topics];
    }
}
