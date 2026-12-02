<?php

namespace Tests\Feature;

use App\Models\{User, Enrollment, Category, Payment, Invoice, Refund, Department};
use App\Services\{StaffRoles, PlatformReports, TeachingService};
use App\Support\{StaffPermissions, SafeCsv};
use App\Navigation\Navigation;
use Illuminate\Support\Facades\{DB, Hash, Cache};
use Spatie\Permission\Models\Role;
use Tests\TeachingCase;

class PlatformOperationsTest extends TeachingCase
{
    private function custom(array $permissions = ['reports.view']): User
    {
        $super = $this->account('super_admin');
        $role = app(StaffRoles::class)->save($super, ['name' => 'staff_test', 'permissions' => $permissions]);
        $u = $this->account('student'); app(StaffRoles::class)->assign($super, $u, $role);
        $u->unsetRelation('roles');
        $u->forceFill(['two_factor_secret' => encrypt('TESTSECRET'), 'two_factor_confirmed_at' => now()])->save();
        return $u;
    }
    private function period(): string { return 'from='.now()->startOfMonth()->toDateString().'&to='.now()->endOfMonth()->toDateString(); }

    public function test_limited_custom_role_is_enforced_on_old_and_new_screens_and_navigation(): void
    {
        $u = $this->custom(['reports.view', 'payments.manage']); $this->actingAs($u);
        $this->getJson('/admin/reports?'.$this->period())->assertOk();
        $this->get('/admin/payments')->assertOk();
        foreach (['/admin/users', '/admin/programs', '/admin/forms', '/admin/settings', '/admin/audit', '/admin/roles', '/admin/privacy', '/certificates', '/dashboard/stats', '/teaching/content'] as $url) $this->getJson($url)->assertForbidden();
        $nav = collect(app(Navigation::class)->for($u))->pluck('items')->flatten(1)->pluck('href');
        $this->assertTrue($nav->contains('/admin/payments'));
        $this->assertFalse($nav->contains('/admin/users')); $this->assertFalse($nav->contains('/admin'));
        $this->assertFalse($u->can('update', $this->program));
        $this->assertFalse($u->can('manage', $this->student));
        $this->assertFalse($u->can('manage', Role::class));
    }

    public function test_custom_staff_requires_two_factor_and_can_use_only_admin_login_portal(): void
    {
        $u = $this->custom(); $u->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->actingAs($u)->getJson('/admin/reports?'.$this->period())->assertStatus(423);
        $this->get('/dashboard')->assertRedirect('/account/security');
        $this->assertSame(['/account/security'], collect(app(Navigation::class)->for($u))->pluck('items')->flatten(1)->pluck('href')->all());
        $this->postJson('/user/confirmed-two-factor-authentication', ['code' => 'bad'])->assertUnprocessable();
        $this->post('/logout');
        $this->post('/login', ['login' => $u->email, 'password' => 'password1234', 'portal' => 'learner'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => $u->email, 'password' => 'password1234', 'portal' => 'admin'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($u);
    }

    public function test_roles_are_super_admin_only_preserve_base_roles_validate_matrix_and_audit_changes(): void
    {
        $this->actingAs($this->account('admin'))->postJson('/admin/roles', ['name' => 'staff_finance', 'permissions' => ['payments.manage']])->assertForbidden();
        $this->actingAs($this->account('super_admin'));
        $this->postJson('/admin/roles', ['name' => 'admin', 'permissions' => []])->assertUnprocessable();
        $this->postJson('/admin/roles', ['name' => 'staff_finance', 'permissions' => ['arbitrary.permission']])->assertUnprocessable();
        $id = $this->postJson('/admin/roles', ['name' => 'staff_finance', 'permissions' => ['payments.manage']])->assertCreated()->json('id');
        $this->postJson('/admin/roles', ['name' => 'staff_finance', 'permissions' => []])->assertUnprocessable();
        $this->putJson('/admin/roles/'.Role::findByName('admin')->id, ['permissions' => []])->assertUnprocessable();
        $guardian = $this->account('guardian'); $child = $this->account('student', ['guardian_id' => $guardian->id]);
        $this->putJson('/admin/staff/'.$child->id.'/role', ['role_id' => $id])->assertForbidden();
        $this->putJson('/admin/staff/'.$this->student->id.'/role', ['role_id' => $id])->assertOk();
        $this->assertSame('staff_finance', $this->student->fresh()->role);
        $this->assertDatabaseHas('activity_log', ['event' => 'role.assigned']);
        $this->getJson('/admin/roles')->assertOk()->assertJsonFragment(['payments.manage']);
    }

    public function test_permission_revocation_takes_effect_on_next_request_and_on_policy_checks(): void
    {
        $u = $this->custom(['reports.view']); $this->actingAs($u)->getJson('/admin/reports?'.$this->period())->assertOk();
        $super = User::role('super_admin')->first();
        $this->actingAs($super)->putJson('/admin/roles/'.$u->roles->first()->id, ['permissions' => []])->assertOk();
        $this->actingAs($u->fresh())->getJson('/admin/reports?'.$this->period())->assertForbidden();
    }

    public function test_report_cash_net_refunds_attendance_completion_and_teacher_load_use_date_and_category_filters(): void
    {
        $admin = $this->account('admin'); $this->actingAs($admin);
        $seat = Enrollment::where('student_id', $this->student->id)->first(); $seat->forceFill(['status' => 'completed'])->save();
        $invoice = Invoice::create(['number' => 'TEST-001', 'user_id' => $this->student->id, 'student_id' => $this->student->id, 'enrollment_id' => $seat->id,
            'period_start' => now()->startOfMonth(), 'period_end' => now()->endOfMonth(), 'subtotal_cents' => 2000, 'amount_cents' => 2000, 'currency' => 'EUR', 'snapshot' => []]);
        $pay = Payment::create(['invoice_id' => $invoice->id, 'gateway' => 'bank_transfer', 'amount_cents' => 2000, 'currency' => 'EUR', 'idempotency_key' => 'test-unique']);
        $pay->forceFill(['status' => 'partially_refunded', 'confirmed_at' => now(), 'refunded_cents' => 500])->save();
        Refund::create(['payment_id' => $pay->id, 'amount_cents' => 500, 'created_by' => $admin->id]);
        $session = $this->cohort->sessions()->create(['number' => 1, 'starts_at' => now()->startOfDay()->addHour(), 'ends_at' => now()->startOfDay()->addHours(2)]);
        app(TeachingService::class)->attendance($session, $this->student->id, 'late');
        $this->getJson('/admin/reports?'.$this->period())->assertOk()->assertJsonPath('gross_cents', 2000)->assertJsonPath('net_cents', 1500)->assertJsonPath('enrolments', 1)
            ->assertJsonPath('completion_percent', 100)->assertJsonPath('attendance_percent', 100)->assertJsonPath('teacher_load.0.sessions', 1)->assertJsonPath('teacher_load.0.minutes', 60);
        $category = Category::where('id', '!=', $this->program->category_id)->firstOrFail();
        $this->getJson('/admin/reports?'.$this->period().'&category_id='.$category->id)->assertJsonPath('net_cents', 0)->assertJsonPath('enrolments', 0)->assertJsonPath('attendance_percent', null);
        $this->get('/admin/reports?'.$this->period().'&format=csv')->assertOk()->assertDownload('reports.csv');
        $this->getJson('/admin/reports?from=invalid&to=2026-11-01')->assertUnprocessable();
        $this->getJson('/admin/reports?from=2026-11-02&to=2026-01-01')->assertUnprocessable();
        $this->actingAs($this->teacher)->getJson('/admin/reports?'.$this->period())->assertForbidden();
    }

    public function test_report_query_count_does_not_grow_with_teacher_or_session_count(): void
    {
        $s = app(PlatformReports::class); $f = ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()];
        DB::enableQueryLog(); $s->data($f); $before = count(DB::getQueryLog()); DB::disableQueryLog();
        for ($i = 1; $i <= 8; $i++) $this->cohort->sessions()->create(['number' => $i, 'starts_at' => now()->addMinutes($i), 'ends_at' => now()->addMinutes($i + 30)]);
        DB::flushQueryLog(); DB::enableQueryLog(); $s->data($f); $after = count(DB::getQueryLog()); DB::disableQueryLog();
        $this->assertSame($before, $after); $this->assertLessThanOrEqual(6, $after);
    }

    public function test_audit_view_and_csv_omit_secrets_arbitrary_properties_and_private_notes(): void
    {
        $admin = $this->account('admin'); activity('test')->causedBy($admin)->withProperties(['password' => 'SECRET-PASSWORD', 'notes' => 'SECRET-ANSWER-KEY'])->event('test.secret')->log('SECRET-DESCRIPTION');
        $this->actingAs($admin)->getJson('/admin/audit?event=test.secret&actor_id='.$admin->id)->assertOk()->assertJsonCount(1, 'data')->assertDontSee('SECRET-PASSWORD')->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('SECRET-DESCRIPTION');
        $csv = $this->get('/admin/audit?event=test.secret&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('test.secret', $csv); $this->assertStringNotContainsString('SECRET-', $csv);
        $this->actingAs($this->student)->getJson('/admin/audit')->assertForbidden();
    }

    public function test_users_import_has_bounded_dry_run_atomic_validation_no_privileged_roles_and_pending_accounts(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->actingAs($this->account('admin'));
        $csv = "name,email,role,locale\nNew,new@example.test,student,en\nTeacher,newteacher@example.test,teacher,fr\n";
        $this->postJson('/admin/users/import', ['csv' => $csv, 'dry_run' => true])->assertOk()->assertJsonPath('valid', true)->assertJsonPath('created', 0);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
        $this->postJson('/admin/users/import', ['csv' => $csv, 'dry_run' => false])->assertOk()->assertJsonPath('created', 2);
        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'status' => 'pending', 'terms_accepted_at' => null]);
        $this->assertSame('teacher', User::where('email', 'newteacher@example.test')->first()->role);
        $this->postJson('/admin/users/import', ['csv' => $csv, 'dry_run' => true])->assertJsonPath('valid', false);
        $this->postJson('/admin/users/import', ['csv' => $csv, 'dry_run' => false])->assertUnprocessable();
        $bad = "name,email,role,locale\nValid,valid@example.test,student,en\nAdmin,bad@example.test,super_admin,en\n";
        $this->postJson('/admin/users/import', ['csv' => $bad, 'dry_run' => true])->assertJsonPath('valid', false);
        $this->postJson('/admin/users/import', ['csv' => $bad, 'dry_run' => false])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'valid@example.test']);
        $this->postJson('/admin/users/import', ['csv' => "name,email,role,password\nX,x@example.test,student,secret", 'dry_run' => true])->assertUnprocessable();
        $this->postJson('/admin/users/import', ['csv' => "name,email,role,locale\n".str_repeat("X,x@example.test,student,en\n", 201), 'dry_run' => true])->assertUnprocessable();
        $this->assertDatabaseHas('activity_log', ['event' => 'users.imported']);
    }

    public function test_csv_export_excludes_children_passwords_and_neutralizes_formulas(): void
    {
        $guardian = $this->account('guardian'); $this->account('student', ['guardian_id' => $guardian->id, 'name' => 'PRIVATE-CHILD']);
        $this->student->update(['name' => '=FORMULA()']);
        $csv = $this->actingAs($this->account('admin'))->get('/admin/users/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=FORMULA()", $csv);
        foreach (['PRIVATE-CHILD', 'password', 'remember_token', 'two_factor', '$2y$'] as $secret) $this->assertStringNotContainsString($secret, $csv);
        $this->actingAs($this->teacher)->getJson('/admin/users/export')->assertForbidden();
    }

    public function test_teachers_create_and_edit_only_their_own_drafts_submit_but_cannot_approve_price_or_publish(): void
    {
        $this->actingAs($this->teacher);
        $id = $this->postJson('/admin/course-builder', ['department_id' => $this->program->department_id, 'template' => 'blank'])->assertCreated()->assertJsonPath('program.created_by', $this->teacher->id)->json('program.id');
        $url = '/admin/course-builder/'.$id;
        $this->patchJson($url, ['revision' => 0, 'descriptions' => ['ar' => 'Arabic source', 'en' => 'Reviewed English', 'fr' => 'French']])->assertOk()->assertJsonPath('program.descriptions.en', 'Reviewed English');
        $this->actingAs($this->account('teacher'))->patchJson($url, ['revision' => 1, 'titles' => ['ar' => 'Other']])->assertForbidden();
        $this->actingAs($this->teacher)->postJson($url.'/transition', ['revision' => 1, 'action' => 'approve'])->assertForbidden();
        $this->postJson($url.'/pricing', ['revision' => 1])->assertForbidden();
        $this->postJson($url.'/transition', ['revision' => 1, 'action' => 'publish'])->assertForbidden();
        $this->postJson($url.'/transition', ['revision' => 1, 'action' => 'submit'])->assertOk()->assertJsonPath('program.state', 'in_review');
        $this->patchJson($url, ['revision' => 2, 'titles' => ['ar' => 'After submit']])->assertForbidden();
        $this->actingAs($this->account('admin'))->postJson($url.'/transition', ['revision' => 2, 'action' => 'approve'])->assertOk()->assertJsonPath('program.state', 'approved');
    }

    public function test_new_backend_locale_tables_have_filled_matching_keys(): void
    {
        $sets = [];
        foreach (['ar','en','fr'] as $l) {
            $rows = require lang_path($l.'/completeness.php'); $sets[] = array_keys($rows);
            foreach ($rows as $v) { $this->assertNotSame('', $v); $this->assertStringNotContainsString('???', $v); }
        }
        $this->assertSame($sets[0], $sets[1]); $this->assertSame($sets[1], $sets[2]);
    }
}
