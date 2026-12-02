<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamService
{
    public function questions(array $input): array
    {
        return array_map(function ($q) {
            $options = array_map(fn ($text) => ['id' => (string) Str::uuid(), 'text' => $text], array_values($q['options']));
            return ['id' => (string) Str::uuid(), 'prompt' => $q['prompt'], 'options' => $options,
                'correct_option_id' => $options[$q['correct_index']]['id'], 'points' => (int) $q['points']];
        }, array_values($input));
    }

    public function unlocked(Exam $exam, User $student): bool
    {
        return !\App\Models\Lesson::where('exam_id',$exam->id)->get()->contains(fn($l)=>count(app(LessonProgression::class)->reasons($l,$student))>0);
    }

    public function allowed(Exam $exam, User $student): int
    {
        return (int) (DB::table('exam_retake_grants')->where('exam_id', $exam->id)->where('student_id', $student->id)->value('allowed_attempts') ?? 1);
    }

    public function start(Exam $exam, User $student): \App\Models\ExamSitting
    {
        abort_unless($student->isApproved() && $student->hasRole('student'), 403);
        return DB::transaction(function () use ($exam, $student) {
            $locked = Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'open' && app(LearningAccess::class)->seats($student)->where('cohort_id', $locked->cohort_id)->exists(), 403);
            $sitting = \App\Models\ExamSitting::where('exam_id', $exam->id)->where('student_id', $student->id)->whereNull('exam_attempt_id')->first();
            if ($sitting) return $sitting;
            abort_unless($this->unlocked($locked,$student),403);
            $number = 1 + (int) $locked->attempts()->where('student_id', $student->id)->max('attempt_number');
            abort_if($number > $this->allowed($locked, $student), 403);
            $questions = $locked->questions;
            if ($locked->draw_count) { shuffle($questions); $questions = array_slice($questions, 0, $locked->draw_count); }
            if ($locked->shuffle_options) foreach ($questions as &$q) shuffle($q['options']);
            unset($q);
            return \App\Models\ExamSitting::create(['exam_id' => $exam->id, 'student_id' => $student->id, 'attempt_number' => $number,
                'questions' => $questions, 'answers' => [], 'started_at' => now(), 'expires_at' => $locked->duration_minutes ? now()->addMinutes($locked->duration_minutes) : null]);
        });
    }

    public function saveAnswers(\App\Models\ExamSitting $sitting, User $student, array $answers, ?int $revision = null): int
    {
        abort_unless($sitting->student_id === $student->id && $student->isApproved(), 403);
        return DB::transaction(function () use ($sitting, $student, $answers, $revision) {
            $exam = Exam::whereKey($sitting->exam_id)->lockForUpdate()->firstOrFail();
            $s = \App\Models\ExamSitting::whereKey($sitting->id)->lockForUpdate()->firstOrFail();
            abort_unless(!$s->exam_attempt_id && $exam->status === 'open' && (!$s->expires_at || now()->lt($s->expires_at)) &&
                app(LearningAccess::class)->seats($student)->where('cohort_id', $exam->cohort_id)->exists(), 403);
            $this->validateAnswers($s->questions, $answers, false);
            abort_if($revision !== null && $revision !== $s->answers_revision, 409);
            $s->update(['answers' => $answers, 'answers_revision' => $s->answers_revision + 1]);
            return $s->answers_revision;
        });
    }

    private function validateAnswers(array $questions, array $answers, bool $all): void
    {
        $byId = collect($questions)->keyBy('id');
        if ($all && count($questions) !== count($answers)) throw ValidationException::withMessages(['answers' => __('exams.answer_all')]);
        foreach ($answers as $id => $selected) {
            if (!$byId->has($id) || !is_string($selected) || !in_array($selected, array_column($byId[$id]['options'], 'id'), true))
                throw ValidationException::withMessages(['answers' => __('exams.invalid_option')]);
        }
    }

    public function submit(Exam $exam, User $student, array $answers, ?int $sittingId = null): ExamAttempt
    {
        abort_unless($student->isApproved() && $student->hasRole('student'), 403);
        return DB::transaction(function () use ($exam, $student, $answers, $sittingId) {
            $locked = Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            $existing = $locked->attempts()->where('student_id', $student->id)->latest('attempt_number')->first();
            if (!$sittingId && $existing) return $existing;
            $s = $sittingId ? \App\Models\ExamSitting::whereKey($sittingId)->where('exam_id', $exam->id)->where('student_id', $student->id)->lockForUpdate()->firstOrFail() : $this->start($locked, $student);
            if ($s->exam_attempt_id) return ExamAttempt::findOrFail($s->exam_attempt_id);
            abort_unless($locked->status === 'open' && app(LearningAccess::class)->seats($student)->where('cohort_id', $locked->cohort_id)->exists(), 403);
            $expired = $s->expires_at && now()->gte($s->expires_at);
            $answers = $expired ? $s->answers : $answers;
            $questions = $s->questions;
            $this->validateAnswers($questions, $answers, !$expired);
            $score = 0; $max = 0; $review = [];
            foreach ($questions as $q) {
                $selected = $answers[$q['id']] ?? null;
                $earned = $selected === $q['correct_option_id'] ? $q['points'] : 0;
                $score += $earned; $max += $q['points'];
                $review[] = ['prompt' => $q['prompt'], 'options' => $q['options'], 'selected_option_id' => $selected, 'score' => $earned, 'max_score' => $q['points']];
            }
            $attempt = $locked->attempts()->create(['student_id' => $student->id, 'score' => $score, 'max_score' => $max,
                'review' => $review, 'submitted_at' => now(), 'attempt_number' => $s->attempt_number, 'passed' => 100 * $score / max(1, $max) >= ($locked->pass_percent ?? 60)]);
            $s->update(['exam_attempt_id' => $attempt->id, 'answers' => $answers]);
            if($attempt->passed) foreach(\App\Models\Lesson::where('exam_id',$locked->id)->where('status','published')->get() as $lesson) {
                \App\Models\LessonProgress::updateOrCreate(['program_id'=>$lesson->program_id,'student_id'=>$student->id,'lesson_key'=>'lesson-'.$lesson->id],['completed_at'=>now()]);
            }
            activity('exams')->causedBy($student)->performedOn($locked)->event('exam.submitted')->log('exam.submitted');
            return $attempt;
        });
    }
}
