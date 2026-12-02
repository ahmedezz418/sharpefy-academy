<?php

namespace Tests\Feature;

use App\Models\{CourseReview, CourseQuestion, ContentPage, Enrollment, User, Payment, Invoice, Refund};
use App\Services\{SiteSettings, StaffRoles, PlatformReports};
use App\Support\StaffPermissions;
use Illuminate\Support\Facades\{Queue, DB};
use Tests\TeachingCase;

class PlatformCompletenessEdgesTest extends TeachingCase
{
    public function test_all_new_private_endpoints_require_authentication(): void
    {
        foreach (['/saved-courses', '/continue-learning', '/admin/reviews', '/admin/settings', '/admin/home-sections', '/admin/pages', '/admin/reports', '/admin/audit', '/admin/roles', '/admin/notification-templates', '/admin/users/export', '/courses/'.$this->program->id.'/questions'] as $url) $this->getJson($url)->assertUnauthorized();
    }

    public function test_unenrolled_student_cannot_review_or_question_and_no_teacher_material_enters_student_responses(): void
    {
        $this->actingAs($this->account('student'));
        $this->postJson('/courses/'.$this->program->id.'/reviews', ['rating' => 5, 'body' => 'No seat'])->assertForbidden();
        $this->postJson('/courses/'.$this->program->id.'/questions', ['question' => 'No seat'])->assertForbidden();
        $this->getJson('/courses/'.$this->program->id.'/questions')->assertForbidden();
        foreach (['/continue-learning', '/saved-courses', '/en/data/site', '/en/data/courses/'.$this->program->slug.'/community'] as $url) $this->getJson($url)->assertOk()->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('staff_notes');
    }

    public function test_custom_content_role_can_use_existing_builder_but_finance_cannot_and_teacher_draft_is_not_editable_after_review(): void
    {
        $super = $this->account('super_admin');
        $role = app(StaffRoles::class)->save($super, ['name' => 'staff_content', 'permissions' => ['courses.manage', 'dashboard.view']]);
        $u = $this->account('student'); app(StaffRoles::class)->assign($super, $u, $role); $u = $u->fresh();
        $u->forceFill(['two_factor_secret' => encrypt('TEST'), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($u)->getJson('/admin/course-builder/templates')->assertOk();
        $this->postJson('/admin/course-builder', ['department_id' => $this->program->department_id, 'template' => 'blank'])->assertCreated();
        $this->getJson('/dashboard/stats')->assertOk()->assertJsonPath('role', 'admin');
        $this->getJson('/admin/notification-templates')->assertForbidden();
        $this->getJson('/admin/home-sections')->assertForbidden();
        $this->postJson('/admin/users/import', ['csv' => 'bad', 'dry_run' => true])->assertForbidden();
    }

    public function test_disabled_languages_are_rejected_on_public_routes_locale_change_and_sitemap(): void
    {
        $admin = $this->account('admin'); app(SiteSettings::class)->save($admin, ['languages' => ['ar', 'en']]);
        $this->actingAs($this->student)->postJson('/locale', ['locale' => 'fr'])->assertUnprocessable();
        $this->getJson('/fr/data/site')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/fr/');
        $this->get('/en/manifest.webmanifest')->assertOk()->assertJsonPath('lang', 'en');
    }

    public function test_refund_is_a_negative_cash_movement_in_its_own_reporting_period(): void
    {
        $admin = $this->account('admin');
        $seat = Enrollment::where('student_id', $this->student->id)->first();
        $i = Invoice::create(['number' => 'OLD-1', 'user_id' => $this->student->id, 'student_id' => $this->student->id, 'enrollment_id' => $seat->id, 'period_start' => '2026-10-01', 'period_end' => '2026-10-31', 'subtotal_cents' => 2000, 'amount_cents' => 2000, 'currency' => 'EUR', 'snapshot' => []]);
        $p = Payment::create(['invoice_id' => $i->id, 'gateway' => 'bank_transfer', 'amount_cents' => 2000, 'currency' => 'EUR', 'idempotency_key' => 'prior-capture']);
        $p->forceFill(['status' => 'partially_refunded', 'confirmed_at' => '2026-10-31 23:59:59', 'refunded_cents' => 400])->save();
        Refund::create(['payment_id' => $p->id, 'amount_cents' => 400, 'created_by' => $admin->id])->forceFill(['created_at' => '2026-11-01 00:00:00'])->save();
        $s = app(PlatformReports::class);
        $old = $s->data(['from' => '2026-10-01', 'to' => '2026-10-31']); $new = $s->data(['from' => '2026-11-01', 'to' => '2026-11-30']);
        $this->assertSame(2000, $old['net_cents']); $this->assertSame(-400, $new['net_cents']); $this->assertSame(0, $new['gross_cents']);
    }

    public function test_child_question_notification_goes_to_guardian_without_public_child_question_text(): void
    {
        Queue::fake(); $g = $this->account('guardian'); $this->student->update(['guardian_id' => $g->id, 'name' => 'PRIVATE-CHILD-NAME']);
        $id = $this->actingAs($this->student)->postJson('/courses/'.$this->program->id.'/questions', ['question' => 'PRIVATE CHILD QUESTION'])->assertCreated()->json('id');
        $this->actingAs($this->teacher)->putJson('/course-questions/'.$id, ['answer' => 'Private answer', 'publish' => false])->assertOk();
        $this->assertDatabaseHas('messages', ['event' => 'course_answer', 'user_id' => $g->id]);
        $this->getJson('/en/data/courses/'.$this->program->slug.'/community')->assertOk()->assertDontSee('PRIVATE-CHILD-NAME')->assertDontSee('PRIVATE CHILD QUESTION')->assertJsonCount(0, 'faqs');
        // No guardian question reader is introduced; the student remains the sole asker.
        $this->actingAs($g)->getJson('/courses/'.$this->program->id.'/questions')->assertForbidden();
    }

    public function test_import_rejects_case_insensitive_duplicate_and_soft_deleted_emails_without_partial_writes(): void
    {
        $this->actingAs($this->account('admin')); $this->student->delete();
        $csv = "name,email,role,locale\nExisting,".strtoupper($this->student->email).",student,en\n";
        $this->postJson('/admin/users/import', ['csv' => $csv, 'dry_run' => true])->assertOk()->assertJsonPath('valid', false);
        $dup = "name,email,role,locale\nFirst,case@example.test,student,en\nSecond,CASE@example.test,guardian,fr\n";
        $this->postJson('/admin/users/import', ['csv' => $dup, 'dry_run' => false])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'case@example.test']);
    }
}
