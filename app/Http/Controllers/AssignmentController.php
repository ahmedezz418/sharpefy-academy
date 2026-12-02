<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmissionRequest;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Submission;
use App\Services\AssignmentService;
use App\Services\LearningAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

class AssignmentController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->isStaff() || $r->user()->hasRole('teacher'), 403);
        $scope = Cohort::when(! $r->user()->isStaff(), fn ($q) => $q->where('teacher_id', $r->user()->id));
        $assignments = Assignment::whereIn('cohort_id', (clone $scope)->select('id'))->latest('id')->paginate(20)->withQueryString();
        $cohorts = $scope->with(['enrollments' => fn ($q) => $q->where('status', 'active')->with('student:id,name')])->paginate(20, ['id', 'name'], 'cohorts_page')->withQueryString();

        return Inertia::render('Teaching/Assignments', ['cohorts' => $cohorts->through(fn ($c) => ['id' => $c->id, 'name' => $c->name,
            'students' => $c->enrollments->map(fn ($e) => ['id' => $e->student_id, 'name' => $e->student->name])]), 'assignments' => $assignments]);
    }

    public function create(Request $r, LearningAccess $access, AssignmentService $service)
    {
        $d = $r->validate(['cohort_id' => 'required|integer|exists:cohorts,id', 'student_id' => 'nullable|integer', 'title' => 'required|string|max:255', 'instructions' => 'required|string|max:10000', 'due_at' => 'nullable|date|after:now']);
        $c = Cohort::findOrFail($d['cohort_id']);
        abort_unless($access->cohort($r->user(), $c), 403);
        $a = $service->create($c, $d);

        return redirect('/teaching/assignments/'.$a->id);
    }

    public function reviews(Request $r, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);

        return Inertia::render('Teaching/Reviews', ['assignment' => $assignment->only(['id', 'title', 'instructions']),
            'submissions' => $assignment->submissions()->with('student:id,name')->paginate(20)->through(fn ($s) => $this->submission($s) + ['student' => $s->student->name])]);
    }

    public function review(Request $r, Submission $submission, AssignmentService $service)
    {
        Gate::authorize('update', $submission);
        $d = $r->validate(['status' => 'required|in:accepted,needs_redo', 'feedback' => 'required|string|max:10000']);
        $service->review($submission, $r->user(), $d);

        return back()->with('status', 'saved');
    }

    public function show(Request $r, Assignment $assignment, LearningAccess $access)
    {
        $d = $r->validate(['student_id' => 'nullable|integer']);
        $student = $access->student($r->user(), $d['student_id'] ?? null);
        Gate::forUser($student)->authorize('view', $assignment);
        $s = $assignment->submissions()->where('student_id', $student->id)->first();

        return Inertia::render('Learner/Work', ['assignment' => $assignment->only(['id', 'title', 'instructions', 'due_at']),
            'submission' => $s ? $this->submission($s, $student->id) : null, 'audioLimit' => config('learning.audio_max_seconds'), 'fileLimit' => config('learning.file_max_kb')]);
    }

    public function submit(SubmissionRequest $r, Assignment $assignment, AssignmentService $service)
    {
        Gate::authorize('view', $assignment);
        $service->submit($assignment, $r->user(), $r->validated(), $r->file('upload'));

        return back()->with('status', 'saved');
    }

    public function file(Request $r, Submission $submission, LearningAccess $access)
    {
        $d = $r->validate(['student_id' => 'nullable|integer']);
        if ($r->user()->hasRole('guardian')) {
            $student = $access->student($r->user(), $d['student_id'] ?? null);
            abort_unless($student->id === $submission->student_id && $student->can('view', $submission->assignment), 403);
        } else {
            Gate::authorize('view', $submission);
        }
        abort_unless($submission->path, 404);

        return response()->file(Storage::disk('learning')->path($submission->path), ['Content-Type' => $submission->mime,
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "sandbox; default-src 'none'"])
            ->setContentDisposition(str_starts_with($submission->mime, 'audio/') ? 'inline' : 'attachment', $submission->name);
    }

    private function submission(Submission $s, ?int $student = null): array
    {
        return $s->only(['id', 'body', 'name', 'mime', 'status', 'feedback']) + ['url' => $s->path ? URL::temporarySignedRoute('submission.file', now()->addMinutes(30), array_filter(['submission' => $s->id, 'student_id' => $student])) : null];
    }
}
