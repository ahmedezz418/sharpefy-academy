<?php

namespace App\Http\Controllers;

use App\Meetings\MeetingManager;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\LearningLog;
use App\Services\LearningAccess;
use App\Services\TeachingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TeachingController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->isStaff() || $r->user()->hasRole('teacher'), 403);
        $cohorts = Cohort::when(! $r->user()->isStaff(), fn ($q) => $q->where('teacher_id', $r->user()->id))->with('sessions')->paginate(15);

        return Inertia::render('Teaching/Sessions', ['cohorts' => $cohorts->through(fn ($c) => ['id' => $c->id, 'name' => $c->name,
            'sessions' => $c->sessions->map(fn ($s) => ['id' => $s->id, 'starts_at' => $s->starts_at->toIso8601String(), 'status' => $s->status])])]);
    }

    public function show(Request $r, ClassSession $session)
    {
        Gate::authorize('update', $session);
        $logs = LearningLog::where('class_session_id', $session->id)->get()->keyBy('student_id');
        $attendance = Attendance::where('class_session_id', $session->id)->get()->keyBy('student_id');

        return Inertia::render('Teaching/Session', ['session' => ['id' => $session->id, 'starts_at' => $session->starts_at->toIso8601String(),
            'ends_at' => $session->ends_at->toIso8601String(), 'status' => $session->status],
            'students' => app(LearningAccess::class)->participants($session)->values()->map(fn ($e) => [
                'id' => $e->student_id, 'name' => $e->student->name, 'attendance' => $attendance->get($e->student_id)?->status,
                'log' => $logs->get($e->student_id)?->only(['topic', 'task', 'note', 'review_date'])])]);
    }

    public function track(Request $r, ClassSession $session, TeachingService $service)
    {
        Gate::authorize('update', $session);
        $d = $r->validate(['student_id' => 'required|integer', 'attendance' => 'required|in:present,absent,excused',
            'topic' => 'required|string|max:2000', 'task' => 'required|string|max:2000', 'note' => 'required|string|max:4000', 'review_date' => 'required|date_format:Y-m-d']);
        $student=\App\Models\User::findOrFail($d['student_id']);
        abort_unless(app(LearningAccess::class)->canJoin($student,$session),403);
        $service->attendance($session, $d['student_id'], $d['attendance']);
        $service->log($session, $d['student_id'], array_intersect_key($d, array_flip(['topic', 'task', 'note', 'review_date'])));

        return back()->with('status', 'saved');
    }

    public function schedule(Request $r, ClassSession $session, TeachingService $service)
    {
        Gate::authorize('update', $session);
        $d = $r->validate(['starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'status' => 'required|in:scheduled,cancelled,done']);
        $service->reschedule($session, $d);

        return back()->with('status', 'saved');
    }

    public function join(Request $r, ClassSession $session, LearningAccess $access, TeachingService $service)
    {
        $d = $r->validate(['student_id' => 'nullable|integer']);
        if (! $r->user()->can('update', $session)) {
            $student = $access->student($r->user(), $d['student_id'] ?? null);
            abort_unless($access->canJoin($student,$session), 403);
        }
        abort_unless($service->joinable($session), 403);

        return redirect()->away($session->join_url);
    }

    public function fake(Request $r, ClassSession $session)
    {
        abort_if(app()->isProduction(), 404);
        // The fake never opens a real meeting or sends an external request.
        if ($r->user()->hasRole('guardian')) {
            abort_unless($r->user()->children()->get()->contains(fn($child)=>app(LearningAccess::class)->canJoin($child,$session)),403);
        } else {
            Gate::authorize('view', $session);
        }
        abort_unless(app(TeachingService::class)->joinable($session), 403);

        return response('<!doctype html><html><meta charset="utf-8"><title>Fake meeting</title><p>LOCAL FAKE / TEST ONLY</p></html>');
    }

    public function recording(Request $r, ClassSession $session, LearningAccess $access)
    {
        $d = $r->validate(['student_id' => 'nullable|integer']);
        if (! $r->user()->can('update', $session)) {
            $student = $access->student($r->user(), $d['student_id'] ?? null);
            abort_unless($access->seats($student)->where('cohort_id', $session->cohort_id)->exists(), 403);
        }
        abort_unless($session->recording_url, 404);

        return redirect()->away($session->recording_url);
    }

    public function webhook(Request $r, string $provider, MeetingManager $manager, TeachingService $service)
    {
        $event = $manager->driver($provider)->event($r);
        if (isset($event['challenge'])) {
            return response()->json($event['challenge']);
        }
        $service->event($provider, $event);

        return response()->noContent();
    }
}
