<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\Certificate;
use App\Services\CertificatePdf;
use Illuminate\Support\Facades\Storage;
use Tests\TeachingCase;

class CertificatePdfTest extends TeachingCase
{
    protected function setUp(): void { parent::setUp(); $this->withoutVite(); Storage::fake('certificates'); }

    private function payload(): array
    {
        return ['student_id' => $this->student->id, 'program_id' => $this->program->id, 'kind' => 'completion',
            'attested' => true, 'student_display_name' => 'اسم طالب تجريبي', 'program_display_name' => 'دورة تجريبية'];
    }

    public function test_completion_certificate_requires_finished_course_and_is_a_real_private_pdf(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin)->post('/admin/certificates', $this->payload())->assertSessionHasErrors('program_id');
        $this->assertSame(0, Certificate::count());
        $this->get('/certificates')->assertOk();
        $this->program->transitionTo(ProgramState::Started);
        $this->program->transitionTo(ProgramState::Closed);
        $this->post('/admin/certificates', $this->payload())->assertSessionHasNoErrors();
        $c = Certificate::firstOrFail();
        $this->assertStringStartsWith('%PDF-', Storage::disk('certificates')->get($c->pdf_path));
        $this->assertSame('اسم طالب تجريبي', $c->student_display_name);
        $this->student->update(['name' => 'Changed account name']);
        $this->get('/certificates/'.$c->id)->assertSee('اسم طالب تجريبي')->assertDontSee('Changed account name');
        $this->assertArrayNotHasKey('pdf_path', $c->toArray());
        $this->actingAs($this->student)->get('/certificates')->assertOk()->assertInertia(fn ($p) => $p->where('certificates.data.0.student', 'اسم طالب تجريبي'));
        $this->get('/certificates/'.$c->id.'/pdf')->assertOk()->assertDownload('afiidah-certificate-'.$c->code.'.pdf')->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_only_admin_issues_and_only_owner_family_or_staff_downloads(): void
    {
        $this->program->transitionTo(ProgramState::Started);
        $this->program->transitionTo(ProgramState::Closed);
        foreach ([$this->teacher, $this->student, $this->account('guardian')] as $actor) {
            $this->actingAs($actor)->post('/admin/certificates', $this->payload())->assertForbidden();
        }
        $admin = $this->account('admin');
        $this->actingAs($admin)->post('/admin/certificates', $this->payload())->assertSessionHasNoErrors();
        $c = Certificate::first(); $url = '/certificates/'.$c->id.'/pdf';
        $g = $this->account('guardian'); $this->student->update(['guardian_id' => $g->id]);
        $this->actingAs($g)->get($url)->assertOk();
        foreach ([$this->teacher, $this->account('guardian'), $this->account('student')] as $actor) $this->actingAs($actor)->get($url)->assertForbidden();
        $this->actingAs($admin)->post('/admin/certificates/'.$c->id.'/revoke')->assertRedirect();
        $this->actingAs($this->student)->get($url)->assertStatus(410);
        $this->get('/verify/'.$c->code)->assertOk()->assertDontSee('اسم طالب تجريبي')->assertDontSee($this->student->email);
    }

    public function test_generation_failure_rolls_back_the_record(): void
    {
        $this->program->transitionTo(ProgramState::Started);
        $this->program->transitionTo(ProgramState::Closed);
        $admin = $this->account('admin');
        $this->mock(CertificatePdf::class)->shouldReceive('store')->once()->andThrow(new \RuntimeException('Renderer failure'));
        try { app(\App\Services\CertificateService::class)->issue($this->payload(), $admin); $this->fail('Expected renderer failure'); }
        catch (\RuntimeException $e) { $this->assertSame('Renderer failure', $e->getMessage()); }
        $this->assertSame(0, Certificate::count());
    }
}
