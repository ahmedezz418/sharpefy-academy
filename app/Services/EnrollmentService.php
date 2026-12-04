<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\ProgramState;
use App\Enums\Role;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function __construct(private InvoiceService $invoices) {}

    /** Interest is family-scoped and idempotent; it never creates an enrolment or invoice. */
    public function noteInterest(\App\Models\Program $program, User $student, User $actor): \App\Models\WaitlistRequest
    {
        \Illuminate\Support\Facades\Gate::forUser($actor)->authorize('joinWaitlist', $program);
        $ownsStudent = $actor->hasRole(Role::Guardian->value) ? $student->guardian_id === $actor->id : $student->id === $actor->id;
        $this->guard(! $ownsStudent, 'not_your_child');
        $this->guard(! $student->hasRole(Role::Student->value) || ! $student->isApproved(), 'not_a_student');
        return \App\Models\WaitlistRequest::firstOrCreate(['program_id' => $program->id, 'user_id' => $actor->id, 'student_id' => $student->id]);
    }

    /**
     * Seats a student in a cohort, or waitlists them when it is full.
     *
     * The cohort row is locked for the whole decision, so two people clicking at the same moment
     * can never both take the last seat. The unique (cohort, student) key makes a reload harmless.
     *
     * @throws ValidationException with a message key from the enrollment lang file
     */
    public function enroll(Cohort $cohort, User $student, ?User $by = null, bool $asAdmin = false): Enrollment
    {
        return DB::transaction(function () use ($cohort, $student, $by, $asAdmin) {
            $cohort = Cohort::query()->whereKey($cohort->id)->lockForUpdate()->with('program')->firstOrFail();
            $state = $cohort->program->state;
            $this->guard($student->isChild() !== (bool)$cohort->junior_only,'not_open');
            if($cohort->program->programme_type) $this->guard(!app(AcademyLaunch::class)->programmeOpen($cohort->program),'not_open');

            $this->guard(! $student->hasRole(Role::Student->value) || ! $student->isApproved(), 'not_a_student');
            $this->guard($cohort->status === 'cancelled' || $cohort->status === 'completed', 'cohort_closed');
            $this->guard(! $asAdmin && $state !== ProgramState::RegistrationOpen && $state !== ProgramState::Full, 'not_open');
            $this->guard($asAdmin && $state->value === ProgramState::Draft->value, 'not_open');

            $existing = Enrollment::query()->where('cohort_id', $cohort->id)->where('student_id', $student->id)->first();
            $this->guard($existing && $existing->status !== EnrollmentStatus::Cancelled->value, 'duplicate');

            $required = $cohort->program->prerequisites ?? [];
            $completed = Enrollment::where('student_id', $student->id)->where('status', 'completed')
                ->whereHas('cohort.program', fn ($q) => $q->whereIn('code', $required))->with('cohort.program')->get()->map(fn ($e) => $e->cohort->program->code)->all();
            if (array_diff($required, $completed)) {
                throw ValidationException::withMessages(['enroll' => __('discovery.prerequisites_required', ['codes' => implode(', ', array_diff($required, $completed))])]);
            }
            $seatsLeft = $cohort->capacity - $cohort->seatsTaken();
            $holdsSeat = $seatsLeft > 0 && ! (! $asAdmin && $cohort->program->waitlist_only) && $state !== ProgramState::Full;

            $status = match (true) {
                ! $holdsSeat => EnrollmentStatus::Waitlisted,
                $asAdmin => EnrollmentStatus::Active,
                default => EnrollmentStatus::Pending, // becomes active once paid (phase 3)
            };

            $data = ['status' => $status->value, 'enrolled_by' => $by?->id];

            $enrollment = $existing
                ? tap($existing)->update($data)
                : Enrollment::create(['cohort_id' => $cohort->id, 'student_id' => $student->id] + $data);

            // A held seat that must be paid for gets its first invoice (nothing if the plan has no price yet).
            if ($status === EnrollmentStatus::Pending) {
                $this->invoices->createFor($enrollment);
            }

            return $enrollment;
        });
    }

    /** Moves the first waitlisted student into a freed seat. */
    public function promoteNext(Cohort $cohort): ?Enrollment
    {
        return DB::transaction(function () use ($cohort) {
            $cohort = Cohort::query()->whereKey($cohort->id)->lockForUpdate()->firstOrFail();
            if ($cohort->seatsTaken() >= $cohort->capacity) {
                return null;
            }

            $next = Enrollment::query()->where('cohort_id', $cohort->id)
                ->where('status', EnrollmentStatus::Waitlisted->value)->oldest('id')->first();
            $next?->update(['status' => EnrollmentStatus::Pending->value]);

            return $next;
        });
    }

    private function guard(bool $failed, string $reason): void
    {
        if ($failed) {
            throw ValidationException::withMessages(['enroll' => __('enrollment.'.$reason)]);
        }
    }
}
