<?php

namespace App\Services;

use App\Models\{CourseReview, CourseQuestion, Program, User, SavedCourse, LessonProgress, ClassSession};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class CourseCommunity
{
    public function review(User $u, Program $p, array $data): CourseReview
    {
        return DB::transaction(function () use ($u, $p, $data) {
            // The per-account lock and unique key make concurrent submissions deterministic.
            User::whereKey($u->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($u)->authorize('create', [CourseReview::class, $p]);
            if (CourseReview::where('program_id', $p->id)->where('student_id', $u->id)->exists()) throw ValidationException::withMessages(['rating' => __('completeness.review_exists')]);
            return CourseReview::create(['program_id' => $p->id, 'student_id' => $u->id, 'rating' => $data['rating'], 'body' => $data['body']])->fresh();
        });
    }

    public function moderate(User $u, CourseReview $review, string $action): CourseReview
    {
        Gate::forUser($u)->authorize('moderate', $review);
        return DB::transaction(function () use ($u, $review, $action) {
            $r = CourseReview::whereKey($review->id)->lockForUpdate()->firstOrFail();
            $r->status = $action; $r->moderated_by = $u->id; $r->save();
            activity('reviews')->causedBy($u)->performedOn($r)->event('review.'.$action)->log('review.'.$action);
            return $r;
        });
    }

    public function publicReviews(Program $p): array
    {
        $query = CourseReview::publiclyVisible()->where('program_id', $p->id);
        $aggregate = (clone $query)->selectRaw('COUNT(*) AS total, AVG(rating) AS average')->first();
        return ['count' => (int) $aggregate->total, 'average' => $aggregate->average === null ? null : round((float) $aggregate->average, 2),
            'reviews' => $query->with('student:id,name')->latest('id')->limit(20)->get()->map(function ($r) {
                $parts = preg_split('/\s+/u', trim($r->student->name));
                return ['rating' => $r->rating, 'body' => $r->body, 'display_name' => $parts[0].(count($parts) > 1 ? ' '.mb_substr(end($parts), 0, 1).'.' : ''), 'date' => $r->created_at->toDateString()];
            })->all()];
    }

    public function instructorRating(int $teacherId): array
    {
        $r = CourseReview::publiclyVisible()->whereIn('program_id', DB::table('cohorts')->where('teacher_id', $teacherId)->select('program_id'))
            ->selectRaw('COUNT(*) AS total, AVG(rating) AS average')->first();
        return ['count' => (int) $r->total, 'average' => $r->average === null ? null : round((float) $r->average, 2)];
    }

    public function save(User $u, Program $p, bool $saved): void
    {
        Gate::forUser($u)->authorize('create', SavedCourse::class);
        abort_unless($p->state->isListed(), 404);
        DB::transaction(function () use ($u, $p, $saved) {
            User::whereKey($u->id)->lockForUpdate()->firstOrFail();
            if ($saved) SavedCourse::firstOrCreate(['student_id' => $u->id, 'program_id' => $p->id]);
            else SavedCourse::where('student_id', $u->id)->where('program_id', $p->id)->delete();
        });
    }

    public function ask(User $u, Program $p, string $question): CourseQuestion
    {
        Gate::forUser($u)->authorize('create', [CourseQuestion::class, $p]);
        return DB::transaction(function () use ($u, $p, $question) {
            $q = CourseQuestion::create(['program_id' => $p->id, 'student_id' => $u->id, 'question' => $question]);
            foreach (User::whereIn('id', $p->cohorts()->whereHas('enrollments', fn ($e) => $e->where('student_id', $u->id)->where('status', 'active'))->select('teacher_id'))->get() as $teacher) {
                app(CommunicationService::class)->send($teacher, 'course_question', '/courses/'.$p->id.'/questions', 'question:'.$q->id);
            }
            return $q->fresh();
        });
    }

    public function answer(User $u, CourseQuestion $question, array $data): CourseQuestion
    {
        Gate::forUser($u)->authorize('answer', $question);
        return DB::transaction(function () use ($u, $question, $data) {
            $q = CourseQuestion::whereKey($question->id)->lockForUpdate()->firstOrFail();
            $q->answer = $data['answer']; $q->answered_by = $u->id;
            $q->published = $data['publish']; $q->faq = $data['publish'] ? $data['faq'] : null; $q->save();
            app(CommunicationService::class)->send(User::findOrFail($q->student_id), 'course_answer', '/learning', 'answer:'.$q->id.':'.$q->updated_at->format('Uu'));
            activity('questions')->causedBy($u)->performedOn($q)->event('question.answered')->log('question.answered');
            return $q;
        });
    }

    public function continuing(User $u): array
    {
        Gate::forUser($u)->authorize('viewAny', SavedCourse::class);
        $seats = app(LearningAccess::class)->seats($u);
        $programs = Program::whereIn('id', DB::table('cohorts')->whereIn('id', (clone $seats)->select('cohort_id'))->select('program_id'))
            ->select(['id', 'title', 'content'])->with(['lessons' => fn ($q) => $q->where('status', 'published')->with(['files', 'courseUnit']), 'lessonProgress' => fn ($q) => $q->where('student_id', $u->id)])->limit(50)->get();
        $sessions = ClassSession::whereIn('cohort_id', (clone $seats)->select('cohort_id'))->where('status', 'scheduled')->where('ends_at', '>', now())
            ->with('cohort:id,program_id')->orderBy('starts_at')->get(['id', 'cohort_id', 'starts_at'])->groupBy('cohort.program_id');
        return $programs->map(function ($p) use ($u, $sessions) {
            $rows = collect(app(ContentService::class)->rows($p, $u));
            $latest = $p->lessonProgress->whereIn('lesson_key', $rows->pluck('key')->all())->sortByDesc('updated_at')->first();
            $last = $latest ? $rows->firstWhere('key', $latest->lesson_key) : null;
            $next = $sessions->get($p->id)?->first();
            return ['program_id' => $p->id, 'title' => $p->title, 'last_lesson' => $last ? ['key' => $last['key'], 'title' => $last['title']] : null,
                'progress_percent' => $rows->isEmpty() ? 0 : (int) floor(100 * $rows->where('done', true)->count() / $rows->count()),
                'next_session' => $next ? ['id' => $next->id, 'starts_at' => $next->starts_at->toIso8601String()] : null];
        })->all();
    }
}
