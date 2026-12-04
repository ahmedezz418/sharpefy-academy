<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\SessionScheduler;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CohortController extends Controller
{
    public function store(Request $request, Program $program, SessionScheduler $scheduler): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'junior_only' => ['sometimes','boolean'],
            'teacher_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($q) => $q->where('status', 'approved'))],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
            'timezone' => ['required', Rule::in(DateTimeZone::listIdentifiers())],
            'weekdays' => ['required', 'array', 'min:1', 'max:7'],
            'weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'start_time' => ['required', 'date_format:H:i'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        // The teacher must really be a teacher: the rule above only checks the account exists.
        if (! empty($data['teacher_id'])) {
            abort_unless(User::find($data['teacher_id'])?->hasRole(Role::Teacher->value), 422);
        }

        [$cohort,$created]=\Illuminate\Support\Facades\DB::transaction(function()use($program,$data,$scheduler){
            $cohort=$program->cohorts()->create($data+['status'=>'planned']);
            return [$cohort,$scheduler->generate($cohort->load('program'))];
        });

        activity('cohorts')->causedBy($request->user())->performedOn($cohort)
            ->withProperties(['sessions' => $created])->event('cohort.created')->log('cohort.created');

        return redirect("/admin/cohorts/{$cohort->id}")->with('status', 'saved');
    }

    public function show(Cohort $cohort): Response
    {
        $cohort->load(['program', 'teacher:id,name', 'sessions', 'enrollments.student:id,name,email,username,guardian_id']);

        return Inertia::render('Admin/Cohorts/Show', [
            'cohort' => [
                'id' => $cohort->id,
                'name' => $cohort->name,
                'program_id' => $cohort->program_id,
                'program' => $cohort->program->title,
                'teacher' => $cohort->teacher?->name,
                'capacity' => $cohort->capacity,
                'seats_taken' => $cohort->seatsTaken(),
                'timezone' => $cohort->timezone,
                'weekdays' => $cohort->weekdays,
                'plan_id' => $cohort->plan_id,
                'start_time' => substr((string) $cohort->start_time, 0, 5),
                'start_date' => $cohort->start_date->format('Y-m-d'),
            ],
            'sessions' => $cohort->sessions->map(fn ($s) => [
                'id' => $s->id, 'number' => $s->number, 'starts_at' => $s->starts_at->toIso8601String(),
                'ends_at' => $s->ends_at->toIso8601String(), 'status' => $s->status,
            ]),
            'enrollments' => $cohort->enrollments->sortBy('id')->values()->map(fn ($e) => [
                'id' => $e->id,
                'status' => $e->status,
                'student' => $e->student->name,
                'contact' => $e->student->email ?? '@'.$e->student->username,
            ]),
            // Phase 3 replaces this list with a server-side search once there are many students.
            'students' => User::role(Role::Student->value)->where('status', 'approved')->orderBy('name')->limit(300)
                ->get(['id', 'name', 'email', 'username'])
                ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'contact' => $u->email ?? '@'.$u->username]),
            'plans' => $cohort->program->plans()->get()->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price_cents' => $p->price_cents]),
            'statuses' => EnrollmentStatus::values(),
        ]);
    }

    public function enroll(Request $request, Cohort $cohort, EnrollmentService $service): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'integer', 'exists:users,id']]);

        $enrollment = $service->enroll($cohort, User::findOrFail($data['student_id']), $request->user(), asAdmin: true);

        activity('enrollments')->causedBy($request->user())->performedOn($enrollment)
            ->withProperties(['status' => $enrollment->status])->event('enrollment.created')->log('enrollment.created');

        return back()->with('status', $enrollment->status === 'waitlisted' ? 'waitlisted' : 'saved');
    }

    public function updateEnrollment(Request $request, Enrollment $enrollment, EnrollmentService $service): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(EnrollmentStatus::values())]]);

        $freesSeat = in_array($enrollment->status, EnrollmentStatus::seatHolding(), true)
            && ! in_array($data['status'], EnrollmentStatus::seatHolding(), true);

        $enrollment->update(['status' => $data['status']]);
        activity('enrollments')->causedBy($request->user())->performedOn($enrollment)
            ->withProperties(['status' => $data['status']])->event('enrollment.status')->log('enrollment.status');

        if ($freesSeat) {
            $service->promoteNext($enrollment->cohort);
        }

        return back()->with('status', 'saved');
    }
}
