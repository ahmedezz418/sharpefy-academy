<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\FormDefinition;
use App\Models\FormSubmission;
use Database\Seeders\FormSeeder;
use Illuminate\Support\Facades\Queue;
use Tests\TeachingCase;

class CertificatesSupportTest extends TeachingCase
{
    public function test_four_certificate_types_unique_codes_private_print_and_minimal_verification(): void
    {
        Queue::fake();
        $a = $this->account('admin');
        \App\Models\Enrollment::where('student_id', $this->student->id)->update(['status' => 'completed']);
        foreach (['attendance', 'completion', 'level_report', 'ijazah'] as $kind) {
            $this->actingAs($a)->post('/admin/certificates', ['student_id' => $this->student->id, 'program_id' => $this->program->id, 'kind' => $kind, 'details' => 'PRIVATE-REPORT', 'attested' => true])->assertSessionHasNoErrors();
        }
        $this->assertSame(4, Certificate::distinct()->count('code'));
        $c = Certificate::first();
        $g = $this->account('guardian');
        $this->student->update(['guardian_id' => $g->id]);
        $this->actingAs($g)->get('/certificates/'.$c->id)->assertOk()->assertSee('PRIVATE-REPORT')->assertDontSee('SECRET-ANSWER-KEY');
        $this->actingAs($this->account('student'))->get('/certificates/'.$c->id)->assertForbidden();
        $this->get('/verify/'.$c->code)->assertOk()->assertDontSee('PRIVATE-REPORT')->assertDontSee($this->student->email)->assertDontSee('SECRET-ANSWER-KEY');
        $this->actingAs($a)->post('/admin/certificates/'.$c->id.'/revoke')->assertRedirect();
        $this->assertNotNull($c->fresh()->revoked_at);
    }

    public function test_teacher_cannot_issue_and_public_verification_never_lists_child_names(): void
    {
        Queue::fake();
        $g = $this->account('guardian');
        $this->student->update(['guardian_id' => $g->id, 'name' => 'PRIVATE-CHILD-NAME']);
        $payload = ['student_id' => $this->student->id, 'program_id' => $this->program->id, 'kind' => 'ijazah', 'attested' => true];
        $this->actingAs($this->teacher)->post('/admin/certificates', $payload)->assertForbidden();
        $a = $this->account('admin');
        $this->actingAs($a)->post('/admin/certificates', array_replace($payload, ['attested' => false]))->assertSessionHasErrors('attested');
        $this->post('/admin/certificates', $payload)->assertSessionHasNoErrors();
        $c = Certificate::first();
        $this->get('/verify/'.$c->code)->assertOk()->assertDontSee('PRIVATE-CHILD-NAME')->assertDontSee('student_id')->assertDontSee('staff_notes');
        $this->actingAs($this->account('guardian'))->get('/certificates/'.$c->id)->assertForbidden();
    }

    public function test_supported_request_is_confidential_and_approval_binds_coupon_to_named_family_member(): void
    {
        Queue::fake();
        $this->seed(FormSeeder::class);
        $f = FormDefinition::where('kind', 'support')->firstOrFail();
        $g = $this->account('guardian');
        $this->student->update(['guardian_id' => $g->id]);
        $s = FormSubmission::create(['form_definition_id' => $f->id, 'user_id' => $g->id, 'answers' => ['need' => 'CONFIDENTIAL-NEED'], 'schema_snapshot' => $f->fields, 'revision' => $f->revision]);
        $this->actingAs($this->teacher)->get('/admin/forms/'.$f->id.'/submissions')->assertForbidden();
        $admin = $this->account('admin');
        $other = $this->account('student');
        $data = ['code' => 'SUPPORT005', 'percent_off' => 50, 'valid_until' => now()->addMonth()->toDateString(), 'user_id' => $other->id];
        $this->actingAs($admin)->post('/admin/form-submissions/'.$s->id.'/support', $data)->assertSessionHasErrors('user_id');
        $data['user_id'] = $this->student->id;
        $this->post('/admin/form-submissions/'.$s->id.'/support', $data)->assertSessionHasNoErrors();
        $this->post('/admin/form-submissions/'.$s->id.'/support', $data)->assertRedirect();
        $this->assertSame(1, Coupon::count());
        $this->assertSame('approved', $s->fresh()->status);
        $this->assertSame($this->student->id, Coupon::first()->user_id);
        $this->actingAs($other)->get('/requests/'.$s->id)->assertForbidden();
    }
}
