<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function user(Role $role, string $status = 'approved', array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => ucfirst($role->value),
            'email' => $role->value.'-'.uniqid().'@example.test',
            'password' => 'correct-horse-battery',
        ]);
        $user->forceFill(['status' => $status])->save();
        $user->assignRole($role->value);
        $this->enrollStaff($user);

        return $user;
    }

    public function test_an_admin_approves_rejects_suspends_and_reactivates_and_every_step_is_audited(): void
    {
        $admin = $this->user(Role::Admin);
        $student = $this->user(Role::Student, 'pending');
        $this->actingAs($admin);

        $this->post("/admin/users/{$student->id}/approve")->assertRedirect();
        $this->assertSame('approved', $student->fresh()->status);
        $this->assertSame($admin->id, $student->fresh()->approved_by);

        $this->post("/admin/users/{$student->id}/suspend")->assertRedirect();
        $this->assertSame('suspended', $student->fresh()->status);

        $this->post("/admin/users/{$student->id}/reactivate")->assertRedirect();
        $this->post("/admin/users/{$student->id}/reject", ['reason' => 'Duplicate'])->assertRedirect();
        $this->assertSame('rejected', $student->fresh()->status);

        $this->assertSame(
            ['user.approved', 'user.suspended', 'user.reactivated', 'user.rejected'],
            Activity::where('log_name', 'users')->orderBy('id')->pluck('event')->all(),
        );
    }

    public function test_non_staff_cannot_manage_users(): void
    {
        $target = $this->user(Role::Student, 'pending');

        foreach ([Role::Student, Role::Teacher, Role::Guardian] as $role) {
            $this->actingAs($this->user($role))
                ->post("/admin/users/{$target->id}/approve")->assertForbidden();
        }
        $this->assertSame('pending', $target->fresh()->status);
    }

    public function test_an_admin_cannot_touch_another_admin_or_a_super_admin_or_themselves(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin);

        foreach ([$this->user(Role::Admin), $this->user(Role::SuperAdmin), $admin] as $target) {
            $this->post("/admin/users/{$target->id}/suspend")->assertForbidden();
        }
    }

    public function test_a_super_admin_can_suspend_an_admin(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($this->user(Role::SuperAdmin))
            ->post("/admin/users/{$admin->id}/suspend")->assertRedirect();

        $this->assertSame('suspended', $admin->fresh()->status);
    }

    public function test_the_list_filters_by_status_and_searches(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $this->user(Role::Student, 'pending', ['name' => 'Zainab Pending']);
        $this->user(Role::Student, 'approved', ['name' => 'Omar Approved']);

        $this->get('/admin/users?status=pending')
            ->assertInertia(fn ($page) => $page->component('Admin/Users')
                ->has('users.data', 1)->where('users.data.0.name', 'Zainab Pending'));

        $this->get('/admin/users?q=Omar')
            ->assertInertia(fn ($page) => $page->has('users.data', 1)->where('users.data.0.name', 'Omar Approved'));
    }

    public function test_an_admin_creates_a_teacher_who_is_approved_and_gets_a_reset_link(): void
    {
        Notification::fake();
        $this->actingAs($this->user(Role::Admin));

        $this->post('/admin/users/teachers', ['name' => 'Ustadh Ali', 'email' => 'ali@example.test'])->assertRedirect();

        $teacher = User::where('email', 'ali@example.test')->firstOrFail();
        $this->assertTrue($teacher->hasRole('teacher'));
        $this->assertSame('approved', $teacher->status);
        Notification::assertSentTo($teacher, ResetPassword::class);
    }

    public function test_only_a_super_admin_can_impersonate_and_never_another_super_admin(): void
    {
        $student = $this->user(Role::Student);

        $this->actingAs($this->user(Role::Admin))
            ->post("/admin/users/{$student->id}/impersonate")->assertForbidden();

        $super = $this->user(Role::SuperAdmin);
        $this->actingAs($super)
            ->post('/admin/users/'.$this->user(Role::SuperAdmin)->id.'/impersonate')->assertForbidden();
        $this->post("/admin/users/{$super->id}/impersonate")->assertForbidden();
    }

    public function test_impersonation_starts_shows_the_target_stops_and_is_audited(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $student = $this->user(Role::Student);
        $this->actingAs($super);

        $this->post("/admin/users/{$student->id}/impersonate")->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($student);
        $this->get('/student')->assertOk()->assertInertia(fn ($p) => $p->where('impersonating', true));

        // A second impersonation while inside an account is refused.
        $this->post('/admin/users/'.$super->id.'/impersonate')->assertForbidden();

        $this->post('/impersonate/stop')->assertRedirect('/admin/users');
        $this->assertAuthenticatedAs($super);

        $this->assertSame(
            ['impersonation.started', 'impersonation.stopped'],
            Activity::where('log_name', 'impersonation')->orderBy('id')->pluck('event')->all(),
        );
        $this->assertSame($super->id, Activity::where('event', 'impersonation.started')->first()->causer_id);
    }

    public function test_stop_without_starting_is_forbidden(): void
    {
        $this->actingAs($this->user(Role::Admin))->post('/impersonate/stop')->assertForbidden();
    }

    public function test_impersonating_a_pending_account_is_not_kicked_out(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $pending = $this->user(Role::Student, 'pending');

        $this->actingAs($super)->post("/admin/users/{$pending->id}/impersonate");
        $this->get('/student')->assertOk();
    }
}
