<?php

namespace Tests\Feature;

use App\Jobs\BuildPrivacyExport;
use App\Models\Assignment;
use App\Models\FormDefinition;
use App\Models\FormSubmission;
use App\Models\PrivacyRequest;
use App\Models\Submission;
use App\Services\PrivacyConsent;
use App\Services\PrivacyService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TeachingCase;
use ZipArchive;

class PrivacyTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('privacy');
        Storage::fake('forms');
    }

    public function test_export_is_password_confirmed_private_family_scoped_and_has_no_teacher_material(): void
    {
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $a = Assignment::create(['cohort_id' => $this->cohort->id, 'title' => 'Task', 'instructions' => 'Do this']);
        Storage::disk('learning')->put('submissions/student.txt', 'MY-FILE');
        Submission::create(['assignment_id' => $a->id, 'student_id' => $this->student->id, 'body' => 'MY-ANSWER', 'path' => 'submissions/student.txt']);
        $f = FormDefinition::create(['slug' => 'private-test', 'titles' => ['ar' => 'F'], 'fields' => []]);
        Storage::disk('forms')->put('submissions/form.pdf', 'FORM-FILE');
        $s = FormSubmission::create(['form_definition_id' => $f->id, 'user_id' => $this->student->id,
            'answers' => ['document' => ['path' => 'submissions/form.pdf', 'name' => 'document.pdf']], 'schema_snapshot' => [], 'revision' => 1]);
        $s->forceFill(['staff_notes' => 'STAFF-PRIVATE'])->save();
        $this->actingAs($guardian)->post('/account/privacy', ['kind' => 'export', 'subject_id' => $this->student->id])->assertRedirect('/user/confirm-password');
        $this->withSession(['auth.password_confirmed_at' => time()])->post('/account/privacy', ['kind' => 'export', 'subject_id' => $this->student->id])->assertSessionHasNoErrors();
        $this->get('/account/privacy')->assertOk()->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('STAFF-PRIVATE');
        $r = PrivacyRequest::firstOrFail();
        app(PrivacyService::class)->generate($r->id);
        $r->refresh();
        $this->assertSame('ready', $r->status);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('privacy')->path($r->path)));
        $json = $zip->getFromName('data.json');
        $this->assertStringContainsString('MY-ANSWER', $json);
        foreach (['SECRET-ANSWER-KEY', 'STAFF-PRIVATE', 'two_factor', 'password', 'submissions/student.txt', 'submissions/form.pdf'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $this->assertSame('MY-FILE', $zip->getFromName('submissions/1'));
        $this->assertSame('FORM-FILE', $zip->getFromName('forms/'.$s->id.'/document'));
        $zip->close();
        $this->get('/account/privacy/'.$r->id.'/download')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->account('guardian'))->get('/account/privacy/'.$r->id.'/download')->assertForbidden();
        $this->post('/account/privacy', ['kind' => 'export', 'subject_id' => $this->student->id])->assertForbidden();
        $this->actingAs($this->teacher)->get('/account/privacy/'.$r->id.'/download')->assertForbidden();
        $this->actingAs($this->student)->post('/account/privacy', ['kind' => 'export', 'subject_id' => $this->student->id])->assertForbidden();
        $this->student->update(['guardian_id' => null]);
        $this->actingAs($guardian)->get('/account/privacy/'.$r->id.'/download')->assertForbidden();
    }

    public function test_request_retries_are_idempotent_and_exports_expire_and_are_purged(): void
    {
        $service = app(PrivacyService::class);
        $a = $service->request($this->student, $this->student->id, 'export');
        $b = $service->request($this->student, $this->student->id, 'export');
        $this->assertSame($a->id, $b->id);
        $service->generate($a->id);
        $service->generate($a->id);
        $file = $a->fresh()->path;
        $this->travel(25)->hours();
        $this->actingAs($this->student)->withSession(['auth.password_confirmed_at' => now()->timestamp])->get('/account/privacy/'.$a->id.'/download')->assertGone();
        $this->assertSame(1, $service->purgeExpired());
        Storage::disk('privacy')->assertMissing($file);
        $this->assertSame('expired', $a->fresh()->status);
    }

    public function test_deletion_is_reviewed_by_staff_without_an_unapproved_automatic_purge(): void
    {
        $service = app(PrivacyService::class);
        $r = $service->request($this->student, $this->student->id, 'deletion');
        $this->assertSame($r->id, $service->request($this->student, $this->student->id, 'deletion')->id);
        $this->actingAs($this->teacher)->post('/admin/privacy/'.$r->id, ['status' => 'reviewing'])->assertForbidden();
        $admin = $this->account('admin');
        $this->actingAs($admin)->get('/admin/privacy')->assertOk();
        $this->post('/admin/privacy/'.$r->id, ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->post('/admin/privacy/'.$r->id, ['status' => 'reviewing'])->assertRedirect();
        $this->assertSame('reviewing', $r->fresh()->status);
        $this->assertDatabaseHas('users', ['id' => $this->student->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('activity_log', ['event' => 'privacy.reviewed']);
        Queue::assertNotPushed(BuildPrivacyExport::class);
    }

    public function test_export_rechecks_guardian_authority_when_the_job_runs(): void
    {
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $r = app(PrivacyService::class)->request($guardian, $this->student->id, 'export');
        $this->student->update(['guardian_id' => null]);
        app(PrivacyService::class)->generate($r->id);
        $this->assertSame('rejected', $r->fresh()->status);
        $this->assertEmpty(Storage::disk('privacy')->allFiles());
    }

    public function test_consent_records_exact_versions_and_rejects_missing_stale_or_unapproved_policies(): void
    {
        $guardian = $this->account('guardian');
        $input = ['name' => 'Child', 'username' => 'consent.child', 'age_group' => '8-10', 'password' => 'strong-password', 'accept_consent' => true, 'policy_version' => config('privacy.policy_version')];
        $this->actingAs($guardian)->post('/guardian/children', array_merge($input, ['policy_version' => 'stale']))->assertSessionHasErrors('policy_version');
        $this->post('/guardian/children', array_merge($input, ['accept_consent' => false]))->assertSessionHasErrors('accept_consent');
        $this->post('/guardian/children', $input)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('consent_records', ['user_id' => $guardian->id, 'purpose' => 'guardian_child', 'accepted' => true, 'policy_version' => config('privacy.policy_version')]);
        $this->app['env'] = 'production';
        try {
            app(PrivacyConsent::class)->validate(config('privacy.policy_version'));
            $this->fail('Unapproved production consent must fail');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('policy_version', $e->errors());
        }
        $this->app['env'] = 'testing';
        auth()->logout();
        $registration = ['name' => 'Adult', 'email' => 'newadult@example.test', 'role' => 'student', 'password' => 'strong-password', 'password_confirmation' => 'strong-password', 'accept_terms' => true];
        $this->post('/register', $registration)->assertSessionHasErrors('policy_version');
        $this->post('/register', $registration + ['policy_version' => config('privacy.policy_version')])->assertRedirect('/login');
        $this->assertDatabaseHas('consent_records', ['purpose' => 'registration', 'policy_version' => config('privacy.policy_version'), 'accepted' => true]);
    }
}
