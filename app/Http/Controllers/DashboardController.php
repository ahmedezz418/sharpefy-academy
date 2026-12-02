<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\TeachingService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function student(Request $request): Response
    {
        return Inertia::render('Student/Dashboard', ['membership' => app(\App\Services\WorkspaceInsights::class)->membership($request->user())] + $this->learning(collect([$request->user()])));
    }

    public function guardian(Request $request): Response
    {
        return Inertia::render('Guardian/Dashboard', [
            'children' => $request->user()->children()->orderBy('name')->get(['id', 'name'])->count(),
        ] + $this->learning($request->user()->children()->orderBy('name')->get()));
    }

    public function teacher(Request $request): Response
    {
        $cohorts = Cohort::query()->where('teacher_id', $request->user()->id)
            ->whereIn('status', ['planned', 'started'])->with('program')->get();

        $upcoming = ClassSession::query()->whereIn('cohort_id', $cohorts->pluck('id'))
            ->where('status', 'scheduled')->where('ends_at', '>', now())
            ->orderBy('starts_at')->limit(8)->get();

        return Inertia::render('Teacher/Dashboard', [
            'cohorts' => $cohorts->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'program' => $c->program->title,
                'seats_taken' => $c->seatsTaken(), 'capacity' => $c->capacity,
            ]),
            'sessions' => $upcoming->map(fn ($s) => $this->session($s, $cohorts->firstWhere('id', $s->cohort_id))),
        ]);
    }

    /** @param Collection<int, User> $students */
    private function learning(Collection $students): array
    {
        $enrollments = Enrollment::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Pending->value, EnrollmentStatus::Waitlisted->value])
            ->with('cohort.program')->orderBy('id')->get();

        // Only sessions of cohorts the student really sits in. A waitlisted or unpaid seat gets no join link.
        $activeCohorts = $enrollments->where('status', EnrollmentStatus::Active->value)
            ->whereIn('student_id', $students->filter(fn ($s) => $s->isApproved())->pluck('id'))->pluck('cohort_id');
        $sessions = ClassSession::query()->whereIn('cohort_id', $activeCohorts)
            ->where('status', 'scheduled')->where('ends_at', '>', now())
            ->orderBy('starts_at')->get()->groupBy('cohort_id');

        $rows = $enrollments->map(function ($e) use ($students, $sessions) {
            $eligible = $e->status === EnrollmentStatus::Active->value && $students->firstWhere('id', $e->student_id)->isApproved();
            $next = $eligible ? $sessions->get($e->cohort_id)?->first() : null;

            return [
                'id' => $e->id,
                'student' => $students->firstWhere('id', $e->student_id)->name,
                'status' => $e->status,
                'program' => $e->cohort->program->title,
                'cohort' => $e->cohort->name,
                'next' => $next ? $this->session($next, $e->cohort, $e->student_id) : null,
            ];
        })->values();

        return [
            'enrollments' => $rows,
            'next' => $rows->filter(fn ($r) => $r['next'])->sortBy(fn ($r) => $r['next']['starts_at'])->first(),
        ];
    }

    private function session(ClassSession $s, ?Cohort $cohort, ?int $studentId = null): array
    {
        $s->setRelation('cohort', $cohort);

        return [
            'id' => $s->id,
            'number' => $s->number,
            'starts_at' => $s->starts_at->toIso8601String(),
            'ends_at' => $s->ends_at->toIso8601String(),
            'cohort' => $cohort?->name,
            'program' => $cohort?->program->title,
            // The authorization route rechecks the seat and window when clicked.
            'join_url' => app(TeachingService::class)->joinable($s) ? '/sessions/'.$s->id.'/join'.($studentId ? '?student_id='.$studentId : '') : null,
        ];
    }
}
