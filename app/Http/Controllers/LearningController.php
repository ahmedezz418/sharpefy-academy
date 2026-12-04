<?php

namespace App\Http\Controllers;

use App\Http\Requests\LessonRequest;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\LearningLog;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Program;
use App\Services\ContentService;
use App\Services\LearningAccess;
use App\Services\TeachingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class LearningController extends Controller
{
    public function library(Request $r, LearningAccess $access)
    {
        abort_unless($r->user()->isStaff() || $r->user()->hasRole('teacher'), 403);

        return Inertia::render('Teaching/Library', ['programs' => Program::query()->when(! $r->user()->isStaff(),
            fn ($q) => $q->where(fn ($q) => $q->where('created_by', $r->user()->id)->orWhereHas('cohorts', fn ($c) => $c->where('teacher_id', $r->user()->id))))
            ->select(['id', 'title', 'builder_managed'])->orderBy('id')->paginate(20)->through(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'builder_managed' => $p->builder_managed])]);
    }

    public function edit(Request $r, Program $program, LearningAccess $access, ContentService $content)
    {
        abort_unless($access->manages($r->user(), $program), 403);

        return Inertia::render('Teaching/Content', ['program' => ['id' => $program->id, 'title' => $program->title, 'builder_managed' => $program->builder_managed],
            'lessons' => $content->rows($program, drafts: true), 'limits' => ['file' => config('learning.file_max_kb'), 'video' => config('learning.video_max_kb')]]);
    }

    public function save(LessonRequest $r, Program $program, LearningAccess $access, ContentService $content, ?Lesson $lesson = null)
    {
        abort_unless($access->manages($r->user(), $program), 403);
        abort_if($program->builder_managed, 409, __('redesign.builder_required'));
        if ($lesson) {
            abort_unless($lesson->program_id === $program->id, 404);
            Gate::authorize('update', $lesson);
        }
        $content->save($program, $r->validated(), $lesson, $r->file('upload'));

        return back()->with('status', 'saved');
    }

    public function reorder(Request $r, Program $program, LearningAccess $access, ContentService $content)
    {
        abort_unless($access->manages($r->user(), $program), 403);
        abort_if($program->builder_managed, 409, __('redesign.builder_required'));
        $data = $r->validate(['ids' => ['required', 'array'], 'ids.*' => ['required', 'integer', 'distinct']]);
        $content->reorder($program, array_map('intval', $data['ids']));

        return back()->with('status', 'saved');
    }

    public function index(Request $r, LearningAccess $access, ContentService $content)
    {
        $data = $r->validate(['student_id' => ['nullable', 'integer']]);
        $students = $r->user()->hasRole('guardian') ? $r->user()->children()->get(['id', 'name']) : collect([$r->user()]);
        if ($students->isEmpty()) {
            abort_if(isset($data['student_id']), 404);
            $empty = ['data' => [], 'prev_page_url' => null, 'next_page_url' => null];

            return Inertia::render('Learner/Learning', ['students' => [], 'studentId' => null, 'programs' => [], 'next' => null,
                'logs' => $empty, 'attendance' => $empty, 'assignments' => $empty]);
        }
        $student = $access->student($r->user(), $data['student_id'] ?? $students->first()?->id);
        $programs = Program::where(fn ($q) => $q->whereIn('id', Cohort::whereIn('id', $access->seats($student)->select('cohort_id'))->select('program_id'))->orWhereIn('id', app(\App\Services\BundleMemberships::class)->courses($student)->select('id'))->orWhereIn('id',app(\App\Services\ProgrammeSales::class)->courses($student)->select('id')))
            ->with(['lessons' => fn ($q) => $q->where('status', 'published')->with('files'), 'lessonProgress' => fn ($q) => $q->where('student_id', $student->id)])
            ->select(['id', 'title', 'content'])->get();

        return Inertia::render('Learner/Learning', ['students' => $students->map(fn ($s) => ['id' => $s->id, 'name' => $s->name]), 'studentId' => $student->id,
            'logs' => LearningLog::where('student_id', $student->id)->with(['session:id,starts_at', 'session.attendances' => fn ($q) => $q->where('student_id', $student->id)])->latest('id')->paginate(20)->withQueryString()->through(fn ($l) => [
                'date' => $l->session->starts_at->toIso8601String(), 'topic' => $l->topic, 'task' => $l->task, 'note' => $l->note, 'review_date' => $l->review_date,
                'attendance' => $l->session->attendances->first()?->status,
            ]),
            'next' => $this->next($student, $access),
            'attendance' => Attendance::where('student_id', $student->id)->with('session:id,starts_at,recording_url')->latest('id')->paginate(20, ['*'], 'attendance_page')->withQueryString()->through(fn ($a) => [
                'date' => $a->session->starts_at->toIso8601String(), 'status' => $a->status,
                'recording' => $a->session->recording_url ? '/sessions/'.$a->class_session_id.'/recording?student_id='.$student->id : null,
            ]),
            'assignments' => Assignment::whereIn('cohort_id', $access->seats($student)->select('cohort_id'))
                ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
                ->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)])->latest('id')->paginate(20, ['*'], 'tasks_page')->withQueryString()->through(fn ($a) => [
                    'id' => $a->id, 'title' => $a->title, 'due_at' => $a->due_at?->toIso8601String(), 'status' => $a->submissions->first()?->status,
                ]),
            'programs' => $programs->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'lessons' => $content->rows($p, $student)])]);
    }

    private function next($student, LearningAccess $access): ?array
    {
        $s = ClassSession::where(fn($q)=>$q->whereIn('cohort_id', $access->seats($student)->select('cohort_id'))->orWhereIn('id',\App\Models\MakeupRequest::where('student_id',$student->id)->where('status','approved')->select('replacement_session_id')))->where('status', 'scheduled')->where('ends_at', '>', now())->with('cohort.program')->orderBy('starts_at')->get()->first(fn($candidate)=>$access->canJoin($student,$candidate));

        return $s ? ['id' => $s->id, 'number' => $s->number, 'starts_at' => $s->starts_at->toIso8601String(), 'cohort' => $s->cohort->name,
            'program' => $s->cohort->program->title, 'join_url' => app(TeachingService::class)->joinable($s) ? '/sessions/'.$s->id.'/join?student_id='.$student->id : null] : null;
    }

    public function progress(Request $r, Program $program, LearningAccess $access, ContentService $content)
    {
        $data = $r->validate(['key' => ['required', 'string', 'max:100'], 'done' => ['required', 'boolean']]);
        abort_unless($r->user()->hasRole('student') && $access->active($r->user(), $program), 403);
        $content->progress($program, $r->user(), $data['key'], $data['done']);

        return back();
    }

    public function file(Request $r, LessonFile $file, LearningAccess $access)
    {
        $data = $r->validate(['student_id' => ['nullable', 'integer']]);
        if ($r->user()->hasRole('guardian')) {
            $student = $access->student($r->user(), $data['student_id'] ?? null);
            abort_unless($file->lesson->status === 'published' && $access->active($student, $file->lesson->program) && !app(\App\Services\LessonProgression::class)->reasons($file->lesson,$student), 403);
        } else {
            Gate::authorize('view', $file);
        }
        $inline = str_starts_with($file->mime, 'audio/') || str_starts_with($file->mime, 'video/');

        return response()->file(Storage::disk('learning')->path($file->path), [
            'Content-Type' => $file->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
        ])->setContentDisposition($inline ? 'inline' : 'attachment', $file->name);
    }
}
