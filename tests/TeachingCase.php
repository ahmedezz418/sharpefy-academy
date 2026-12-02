<?php

namespace Tests;

use App\Enums\ProgramState;
use App\Models\Department;
use App\Models\Lesson;
use App\Models\Program;
use App\Models\User;
use App\Services\ContentService;
use App\Services\EnrollmentService;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

abstract class TeachingCase extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;

    protected $teacher;

    protected $student;

    protected $program;

    protected $cohort;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DepartmentSeeder::class]);
        Storage::fake('learning');
        $this->teacher = $this->account('teacher');
        $this->student = $this->account('student');
        $this->program = Program::create(['code' => 'TEST', 'slug' => 'test', 'department_id' => Department::first()->id,
            'title' => ['ar' => 'برنامج'], 'sessions_count' => 2, 'minutes_per_session' => 45, 'weeks' => 2,
            'staff_notes' => ['answer' => 'SECRET-ANSWER-KEY'], 'content' => ['units' => [['title' => 'Unit', 'lessons' => [['title' => 'Handbook', 'content' => 'Original text']]]]]]);
        $this->program->forceFill(['state' => ProgramState::RegistrationOpen])->save();
        $this->cohort = $this->program->cohorts()->create(['name' => 'Circle', 'capacity' => 5, 'teacher_id' => $this->teacher->id,
            'timezone' => 'UTC', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addWeek()->toDateString()]);
        app(EnrollmentService::class)->enroll($this->cohort, $this->student, asAdmin: true);
    }

    protected function account(string $role, array $attrs = []): User
    {
        $u = User::create($attrs + ['name' => $role, 'email' => uniqid().'@example.test', 'password' => 'password1234']);
        $u->forceFill(['status' => 'approved'])->save();
        $u->assignRole($role);
        $this->enrollStaff($u);

        return $u;
    }

    protected function lesson(array $extra = []): Lesson
    {
        return app(ContentService::class)->save($this->program, $extra + ['titles' => ['ar' => 'درس'], 'kind' => 'text', 'body' => '<p>Student lesson</p>', 'status' => 'published']);
    }
}
