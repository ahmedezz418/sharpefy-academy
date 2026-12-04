<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Enums\Role;
use App\Models\Cohort;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\SessionScheduler;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AcademicCoreTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DepartmentSeeder::class]);
    }

    private function user(Role $role, array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => ucfirst($role->value).uniqid(),
            'email' => $role->value.'-'.uniqid().'@example.test',
            'password' => 'correct-horse-battery',
        ]);
        $user->forceFill(['status' => 'approved'])->save();
        $user->assignRole($role->value);
        $this->enrollStaff($user);

        return $user;
    }

    private function program(ProgramState $state = ProgramState::RegistrationOpen, array $attrs = []): Program
    {
        $program = Program::create($attrs + [
            'code' => uniqid('T'), // Avoid collisions between multiple courses in the same test.
            'slug' => 't'.uniqid(),
            'department_id' => Department::first()->id,
            'title' => ['ar' => 'برنامج', 'en' => 'Program', 'fr' => 'Programme'],
            'sessions_count' => 3,
            'minutes_per_session' => 45,
            'weeks' => 3,
            'staff_notes' => ['staff_only' => [['content' => 'SECRET-ANSWER-KEY']]],
            'content' => ['units' => [['title' => 'U1', 'lessons' => [['title' => 'L1', 'content' => 'student prompt']]]]],
        ]);
        $program->forceFill(['state' => $state])->save();

        return $program;
    }

    private function cohort(Program $program, int $capacity = 2, array $attrs = []): Cohort
    {
        return $program->cohorts()->create($attrs + [
            'name' => 'Circle A', 'capacity' => $capacity, 'timezone' => 'Europe/Paris',
            'weekdays' => [1], 'start_time' => '18:00', 'start_date' => '2026-10-19', 'status' => 'planned',
        ]);
    }

    // ---- scheduling -------------------------------------------------------------------------

    public function test_a_weekly_session_keeps_its_wall_clock_time_across_the_daylight_saving_change(): void
    {
        $cohort = $this->cohort($this->program(), 2); // Mondays 18:00 Paris from Mon 19 Oct 2026; DST ends Sun 25 Oct

        $this->assertSame(3, app(SessionScheduler::class)->generate($cohort->load('program')));

        $utc = $cohort->sessions()->pluck('starts_at')->map(fn ($d) => $d->format('Y-m-d H:i'))->all();
        $this->assertSame(['2026-10-19 16:00', '2026-10-26 17:00', '2026-11-02 17:00'], $utc);

        foreach ($cohort->sessions as $s) {
            $this->assertSame('18:00', $s->starts_at->copy()->setTimezone('Europe/Paris')->format('H:i'));
            $this->assertSame(45, (int) $s->starts_at->diffInMinutes($s->ends_at));
        }
    }

    public function test_generating_twice_does_not_duplicate_sessions(): void
    {
        $cohort = $this->cohort($this->program())->load('program');
        $scheduler = app(SessionScheduler::class);

        $scheduler->generate($cohort);
        $this->assertSame(0, $scheduler->generate($cohort));
        $this->assertSame(3, $cohort->sessions()->count());
    }

    public function test_a_student_in_cairo_and_a_cohort_in_paris_agree_on_the_instant(): void
    {
        $cohort = $this->cohort($this->program())->load('program');
        app(SessionScheduler::class)->generate($cohort);

        $first = $cohort->sessions()->first()->starts_at;
        $this->assertSame('19:00', $first->copy()->setTimezone('Africa/Cairo')->format('H:i')); // Cairo is still on UTC+3 that day
    }

    public function test_an_admin_creates_a_cohort_and_its_sessions_appear(): void
    {
        $teacher = $this->user(Role::Teacher);
        $program = $this->program();
        $this->actingAs($this->user(Role::Admin));

        $this->post("/admin/programs/{$program->id}/cohorts", [
            'name' => 'Evening', 'teacher_id' => $teacher->id, 'capacity' => 4, 'timezone' => 'Europe/Paris',
            'weekdays' => [2, 4], 'start_time' => '19:30', 'start_date' => now()->addWeek()->format('Y-m-d'),
        ])->assertRedirect();

        $cohort = Cohort::firstOrFail();
        $this->assertSame(3, $cohort->sessions()->count());
        $this->assertSame($teacher->id, $cohort->teacher_id);
        $this->assertTrue(Activity::where('event', 'cohort.created')->exists());
    }

    public function test_a_cohort_cannot_start_in_the_past_or_be_given_a_non_teacher(): void
    {
        $program = $this->program();
        $student = $this->user(Role::Student);
        $this->actingAs($this->user(Role::Admin));
        $ok = ['name' => 'X', 'capacity' => 4, 'timezone' => 'Europe/Paris', 'weekdays' => [1], 'start_time' => '18:00'];

        $this->post("/admin/programs/{$program->id}/cohorts", $ok + ['start_date' => '2020-01-06'])->assertSessionHasErrors('start_date');
        $this->post("/admin/programs/{$program->id}/cohorts", $ok + ['start_date' => now()->addWeek()->format('Y-m-d'), 'teacher_id' => $student->id])->assertStatus(422);
        $this->assertSame(0, Cohort::count());
    }

    // ---- program states ---------------------------------------------------------------------

    public function test_only_the_documented_state_moves_are_allowed(): void
    {
        $program = $this->program(ProgramState::Draft);

        $this->assertFalse($program->state->canMoveTo(ProgramState::RegistrationOpen));
        $program->transitionTo(ProgramState::InReview);
        $program->transitionTo(ProgramState::Approved);
        $program->transitionTo(ProgramState::RegistrationOpen);
        $this->assertSame('registration_open', $program->fresh()->state->value);

        $this->expectException(\DomainException::class);
        $program->transitionTo(ProgramState::Archived);
    }

    public function test_a_bad_state_change_over_http_is_refused_and_a_good_one_is_audited(): void
    {
        $program = $this->program(ProgramState::Draft);
        $this->actingAs($this->user(Role::Admin));

        $this->post("/admin/programs/{$program->id}/state", ['state' => 'registration_open'])->assertSessionHasErrors('state');
        $this->assertSame('draft', $program->fresh()->state->value);

        $this->post("/admin/programs/{$program->id}/state", ['state' => 'in_review'])->assertSessionDoesntHaveErrors();
        $this->assertSame('in_review', $program->fresh()->state->value);
        $this->assertTrue(Activity::where('event', 'program.state')->exists());
    }

    public function test_state_cannot_be_set_by_mass_assignment(): void
    {
        $program = $this->program(ProgramState::Draft);
        $program->update(['state' => 'registration_open']);

        $this->assertSame('draft', $program->fresh()->state->value);
    }

    // ---- enrolment --------------------------------------------------------------------------

    public function test_seats_run_out_then_students_are_waitlisted_and_a_freed_seat_goes_to_the_first_in_line(): void
    {
        $cohort = $this->cohort($this->program(), capacity: 2);
        $service = app(EnrollmentService::class);
        [$a, $b, $c, $d] = collect(range(1, 4))->map(fn () => $this->user(Role::Student))->all();

        $this->assertSame('pending', $service->enroll($cohort, $a)->status);
        $this->assertSame('pending', $service->enroll($cohort, $b)->status);
        $this->assertSame('waitlisted', $service->enroll($cohort, $c)->status);
        $this->assertSame('waitlisted', $service->enroll($cohort, $d)->status);

        Enrollment::where('student_id', $a->id)->update(['status' => 'cancelled']);
        $promoted = $service->promoteNext($cohort);

        $this->assertSame($c->id, $promoted->student_id);
        $this->assertSame('pending', $promoted->fresh()->status);
        $this->assertSame('waitlisted', Enrollment::where('student_id', $d->id)->first()->status);
        $this->assertNull($service->promoteNext($cohort)); // full again
    }

    public function test_enrolling_twice_is_refused_and_a_cancelled_student_can_come_back(): void
    {
        $cohort = $this->cohort($this->program());
        $student = $this->user(Role::Student);
        $service = app(EnrollmentService::class);

        $service->enroll($cohort, $student);
        try {
            $service->enroll($cohort, $student);
            $this->fail('A second enrolment must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('enroll', $e->errors());
        }

        Enrollment::where('student_id', $student->id)->update(['status' => 'cancelled']);
        $this->assertSame('pending', $service->enroll($cohort, $student)->status);
        $this->assertSame(1, Enrollment::count());
    }

    public function test_students_cannot_enrol_while_registration_is_closed_but_a_waitlist_only_program_never_gives_a_seat(): void
    {
        $student = $this->user(Role::Student);
        $service = app(EnrollmentService::class);

        $this->expectException(ValidationException::class);
        try {
            $service->enroll($this->cohort($this->program(ProgramState::Approved)), $student);
        } finally {
            $waitlistOnly = $this->cohort($this->program(ProgramState::RegistrationOpen, ['waitlist_only' => true]), capacity: 10);
            $this->assertSame('waitlisted', $service->enroll($waitlistOnly, $student)->status);
        }
    }

    public function test_an_admin_enrols_straight_to_active_but_never_into_a_draft_program(): void
    {
        $student = $this->user(Role::Student);
        $admin = $this->user(Role::Admin);
        $service = app(EnrollmentService::class);

        $this->assertSame('active', $service->enroll($this->cohort($this->program(ProgramState::Started)), $student, $admin, asAdmin: true)->status);

        $this->expectException(ValidationException::class);
        $service->enroll($this->cohort($this->program(ProgramState::Draft)), $student, $admin, asAdmin: true);
    }

    public function test_a_guardian_can_enrol_their_own_child_and_nobody_elses(): void
    {
        $guardian = $this->user(Role::Guardian);
        $child = $this->user(Role::Student, ['email' => null, 'username' => 'kid.one', 'guardian_id' => $guardian->id]);
        $stranger = $this->user(Role::Student);
        $cohort = $this->cohort($this->program());
        $cohort->update(['junior_only'=>true]);
        $this->actingAs($guardian);

        $this->post("/cohorts/{$cohort->id}/enroll", ['student_id' => $stranger->id])->assertSessionHasErrors('enroll');
        $this->post("/cohorts/{$cohort->id}/enroll", ['student_id' => $child->id])->assertSessionDoesntHaveErrors();

        $this->assertSame([$child->id], Enrollment::pluck('student_id')->all());
        $this->assertSame($guardian->id, Enrollment::first()->enrolled_by);
    }

    public function test_a_student_cannot_enrol_someone_else(): void
    {
        $me = $this->user(Role::Student);
        $other = $this->user(Role::Student);
        $cohort = $this->cohort($this->program());

        $this->actingAs($me)->post("/cohorts/{$cohort->id}/enroll", ['student_id' => $other->id])->assertSessionHasErrors('enroll');
        $this->assertSame(0, Enrollment::count());
    }

    // ---- what each person sees --------------------------------------------------------------

    public function test_the_catalogue_lists_only_open_programs_and_never_leaks_teacher_material(): void
    {
        $open = $this->program(ProgramState::RegistrationOpen);
        $this->program(ProgramState::Draft);
        $this->program(ProgramState::Approved);
        $this->cohort($open);
        $student = $this->user(Role::Student);

        $response = $this->actingAs($student)->get('/programs')->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Learner/Programs')->has('programs', 1));
        $this->assertStringNotContainsString('SECRET-ANSWER-KEY', $response->getContent());
    }

    public function test_a_waitlisted_student_gets_no_join_link_and_no_next_session(): void
    {
        $cohort = $this->cohort($this->program(), capacity: 1);
        app(SessionScheduler::class)->generate($cohort->load('program'));
        $service = app(EnrollmentService::class);
        $service->enroll($cohort, $this->user(Role::Student));
        $waiting = $this->user(Role::Student);
        $service->enroll($cohort, $waiting);

        $this->actingAs($waiting)->get('/student')->assertInertia(fn ($p) => $p->where('next', null)->has('enrollments', 1)->where('enrollments.0.next', null));
    }

    public function test_an_active_student_sees_the_next_session(): void
    {
        $cohort = $this->cohort($this->program(ProgramState::Started), capacity: 3, attrs: ['start_date' => now()->addDays(3)->format('Y-m-d')]);
        app(SessionScheduler::class)->generate($cohort->load('program'));
        $student = $this->user(Role::Student);
        app(EnrollmentService::class)->enroll($cohort, $student, null, asAdmin: true);

        $this->actingAs($student)->get('/student')->assertInertia(fn ($p) => $p->where('next.next.number', 1)->has('enrollments', 1));
    }

    public function test_the_teacher_sees_only_their_own_cohorts(): void
    {
        $mine = $this->user(Role::Teacher);
        $program = $this->program();
        $this->cohort($program, 2, ['teacher_id' => $mine->id, 'name' => 'Mine']);
        $this->cohort($program, 2, ['teacher_id' => $this->user(Role::Teacher)->id, 'name' => 'Theirs']);

        $this->actingAs($mine)->get('/teacher')->assertInertia(fn ($p) => $p->has('cohorts', 1)->where('cohorts.0.name', 'Mine'));
    }

    public function test_admin_screens_are_closed_to_everyone_else(): void
    {
        $program = $this->program();
        foreach ([Role::Student, Role::Guardian, Role::Teacher] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/admin/programs')->assertForbidden();
            $this->get("/admin/programs/{$program->id}")->assertForbidden();
            $this->post("/admin/programs/{$program->id}/state", ['state' => 'in_review'])->assertForbidden();
        }
    }

    // ---- handbook import --------------------------------------------------------------------

    private function handbookFile(array $overrides = []): string
    {
        $row = $overrides + [
            'code' => 'ZZ01', 'title_ar' => 'عنوان', 'title_en' => 'Title', 'title_fr' => 'Titre', 'department' => 'العربية',
            'level' => 'تأسيس', 'age' => '5+', 'prerequisites' => [], 'sessions' => 8, 'minutes_per_session' => 30, 'weeks' => 4,
            'units' => [['title' => 'U1', 'lessons' => [['title' => 'L1', 'content' => 'prompt']]]],
            'student_description' => ['line one', 'line two'], 'student_mid_assessment' => ['m'], 'student_final_assessment' => ['f'],
            'student_assignment_followup' => 'follow', 'staff_only' => [['key' => 'k', 'title' => 'T', 'content' => 'KEY-123']],
            'header' => ['h'], 'admission' => ['a'], 'meetings_role' => [], 'mid_assessment' => [], 'final_assessment' => [],
            'scale_decision' => [], 'assignment_followup' => [], 'pages' => [1, 2],
        ];
        $path = tempnam(sys_get_temp_dir(), 'hb').'.json';
        file_put_contents($path, json_encode(['programs' => [$row]], JSON_UNESCAPED_UNICODE));

        return $path;
    }

    public function test_the_importer_creates_drafts_and_keeps_teacher_material_apart(): void
    {
        $this->artisan('afiidah:import-handbook', ['path' => $this->handbookFile()])->assertSuccessful();

        $program = Program::where('code', 'ZZ01')->firstOrFail();
        $this->assertSame('draft', $program->state->value);
        $this->assertSame('Titre', $program->getTranslation('title', 'fr'));
        $this->assertNull($program->getTranslation('description', 'en', false) ?: null); // never invented
        $this->assertStringNotContainsString('KEY-123', json_encode($program->content));
        $this->assertStringContainsString('KEY-123', json_encode($program->staff_notes));
    }

    public function test_re_importing_updates_text_but_never_the_admins_state(): void
    {
        $this->artisan('afiidah:import-handbook', ['path' => $this->handbookFile()])->assertSuccessful();
        $program = Program::where('code', 'ZZ01')->firstOrFail();
        $program->forceFill(['state' => ProgramState::RegistrationOpen, 'waitlist_only' => true])->save();

        $this->artisan('afiidah:import-handbook', ['path' => $this->handbookFile(['title_ar' => 'عنوان معدّل'])])->assertSuccessful();

        $program->refresh();
        $this->assertSame('registration_open', $program->state->value);
        $this->assertTrue($program->waitlist_only);
        $this->assertSame('عنوان معدّل', $program->getTranslation('title', 'ar'));
        $this->assertSame(1, Program::count());
    }
}
