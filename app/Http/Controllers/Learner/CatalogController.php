<?php

namespace App\Http\Controllers\Learner;

use App\Enums\EnrollmentStatus;
use App\Enums\ProgramState;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\WaitlistRequest;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What a student or guardian sees: only listed programs, only student-facing content.
 * `staff_notes` is never selected into a response here.
 */
class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $students = $user->hasRole(Role::Guardian->value)
            ? $user->children()->orderBy('name')->get(['id', 'name'])
            : collect([['id' => $user->id, 'name' => $user->name]]);
        $studentIds = collect($students)->pluck('id');

        $programs = Program::query()
            ->with(['department', 'cohorts' => fn ($q) => $q->where('status', 'planned')->with('teacher:id,name')->orderBy('start_date')])
            ->where(fn ($q) => $q->whereIn('state', [ProgramState::RegistrationOpen->value, ProgramState::Full->value])
                ->orWhere(fn ($q) => $q->where('state', ProgramState::Approved->value)->where('waitlist_only', true)))
            ->orderBy('department_id')->orderBy('code')->get();

        $taken = Enrollment::query()->whereIn('student_id', $studentIds)
            ->where('status', '!=', EnrollmentStatus::Cancelled->value)->get(['cohort_id', 'student_id', 'status']);
        $waiting = WaitlistRequest::where('user_id', $user->id)->get(['program_id', 'student_id']);

        return Inertia::render('Learner/Programs', [
            'students' => $students,
            'programs' => $programs->map(fn (Program $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'title' => $p->title,
                'department' => $p->department->name,
                'level' => $p->level,
                'age_range' => $p->age_range,
                'sessions_count' => $p->sessions_count,
                'minutes_per_session' => $p->minutes_per_session,
                'weeks' => $p->weeks,
                'state' => $p->state->value,
                'waitlist_only' => $p->waitlist_only,
                'description' => $p->description,
                'cohorts' => $p->cohorts->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'teacher' => $c->teacher?->name,
                    'timezone' => $c->timezone,
                    'weekdays' => $c->weekdays,
                    'start_time' => substr((string) $c->start_time, 0, 5),
                    'start_date' => $c->start_date->format('Y-m-d'),
                    'seats_left' => max(0, $c->capacity - $c->seatsTaken()),
                    'enrolled' => $taken->where('cohort_id', $c->id)->map(fn ($t) => ['student_id' => $t->student_id, 'status' => $t->status])->values(),
                ]),
                'waiting' => $waiting->where('program_id', $p->id)->pluck('student_id')->values(),
            ]),
        ]);
    }

    public function enroll(Request $request, int $cohort, EnrollmentService $service): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'integer']]);
        $student = $this->ownStudent($request, (int) $data['student_id']);
        $cohort = \App\Models\Cohort::findOrFail($cohort);

        $enrollment = $service->enroll($cohort, $student, $request->user());

        return back()->with('status', $enrollment->status === 'waitlisted' ? 'waitlisted' : 'enrolled');
    }

    /** «أبلغني عند فتح التسجيل»: records interest only. It does not hold a seat. */
    public function waitlist(Request $request, Program $program, EnrollmentService $service): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'integer']]);
        $student = $this->ownStudent($request, (int) $data['student_id']);

        $service->noteInterest($program, $student, $request->user());

        return back()->with('status', 'waitlist_noted');
    }

    /** A student acts for themselves; a guardian only for their own children. */
    private function ownStudent(Request $request, int $studentId): \App\Models\User
    {
        $user = $request->user();
        $student = $user->hasRole(Role::Guardian->value)
            ? $user->children()->whereKey($studentId)->first()
            : ($studentId === $user->id ? $user : null);

        if (! $student) {
            throw ValidationException::withMessages(['enroll' => __('enrollment.not_your_child')]);
        }

        return $student;
    }
}
