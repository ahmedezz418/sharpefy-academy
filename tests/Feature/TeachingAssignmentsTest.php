<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Submission;
use App\Services\AssignmentService;
use App\Services\EnrollmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\TeachingCase;

class TeachingAssignmentsTest extends TeachingCase
{
    private function task(?int $studentId = null): Assignment
    {
        return app(AssignmentService::class)->create($this->cohort, ['title' => 'Task', 'instructions' => 'Read and answer', 'student_id' => $studentId]);
    }

    private function wave(int $seconds, bool $lie = false): UploadedFile
    {
        $pcm = str_repeat("\0", $seconds * 32000);
        $bytes = 'RIFF'.pack('V', 36 + strlen($pcm)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16).'data'.pack('V', $lie ? 2 : strlen($pcm)).$pcm;

        return UploadedFile::fake()->createWithContent('answer.wav', $bytes);
    }

    public function test_text_submission_review_redo_and_acceptance_obey_ownership_and_state(): void
    {
        $a = $this->task();
        $this->actingAs($this->student)->post('/work/'.$a->id, ['body' => 'My answer', 'audio' => false])->assertRedirect();
        $s = Submission::firstOrFail();
        $this->actingAs($this->account('teacher'))->post('/teaching/submissions/'.$s->id, ['status' => 'accepted', 'feedback' => 'Feedback'])->assertForbidden();
        $this->actingAs($this->teacher)->post('/teaching/submissions/'.$s->id, ['status' => 'needs_redo', 'feedback' => 'Try again'])->assertRedirect();
        $this->actingAs($this->student)->get('/work/'.$a->id)->assertSee('Try again')->assertDontSee('SECRET-ANSWER-KEY');
        $this->post('/work/'.$a->id, ['body' => 'Second answer', 'audio' => false])->assertRedirect();
        $this->actingAs($this->teacher)->post('/teaching/submissions/'.$s->id, ['status' => 'accepted', 'feedback' => 'Accepted'])->assertRedirect();
        $this->post('/teaching/submissions/'.$s->id, ['status' => 'needs_redo', 'feedback' => 'Stale review'])->assertSessionHasErrors('status');
        $this->actingAs($this->student)->post('/work/'.$a->id, ['body' => 'Third', 'audio' => false])->assertSessionHasErrors('body');
        $this->assertSame(1, Submission::count());
    }

    public function test_assignment_scope_guards_targeted_tasks_and_family_submissions(): void
    {
        $a = $this->task($this->student->id);
        $other = $this->account('student');
        app(EnrollmentService::class)->enroll($this->cohort, $other, asAdmin: true);
        $this->actingAs($other)->get('/work/'.$a->id)->assertForbidden();
        $this->get('/learning')->assertInertia(fn ($p) => $p->has('assignments.data', 0));
        $this->actingAs($this->student)->post('/work/'.$a->id, ['body' => 'CHILD-PRIVATE', 'audio' => false])->assertRedirect();
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $this->actingAs($guardian)->get('/work/'.$a->id.'?student_id='.$this->student->id)->assertSee('CHILD-PRIVATE')->assertDontSee('SECRET-ANSWER-KEY');
        $this->post('/work/'.$a->id, ['body' => 'No', 'audio' => false])->assertForbidden();
        $this->actingAs($this->account('guardian'))->get('/work/'.$a->id.'?student_id='.$this->student->id)->assertNotFound();
        $this->actingAs($this->account('teacher'))->get('/teaching/assignments/'.$a->id)->assertForbidden();
    }

    public function test_audio_checks_actual_duration_and_private_file_delivery(): void
    {
        config(['learning.audio_max_seconds' => 2]);
        $a = $this->task();
        $this->actingAs($this->student)->post('/work/'.$a->id, ['audio' => true, 'upload' => $this->wave(3)])->assertSessionHasErrors('upload');
        $this->post('/work/'.$a->id, ['audio' => true, 'upload' => $this->wave(3, lie: true)])->assertSessionHasErrors('upload');
        $this->post('/work/'.$a->id, ['audio' => true, 'upload' => $this->wave(1)])->assertSessionHasNoErrors();
        $s = Submission::firstOrFail();
        $url = URL::temporarySignedRoute('submission.file', now()->addMinutes(5), ['submission' => $s->id]);
        $this->get($url)->assertOk();
        $this->get('/submission-files/'.$s->id)->assertForbidden();
        $this->actingAs($this->account('student'))->get($url)->assertForbidden();
        $this->actingAs($this->teacher)->get($url)->assertOk();
    }

    public function test_file_mime_caps_and_deadlines_are_enforced(): void
    {
        $a = $this->task();
        $this->actingAs($this->student)->post('/work/'.$a->id, ['audio' => false, 'upload' => UploadedFile::fake()->createWithContent('evil.pdf', '<?php die();')])->assertSessionHasErrors('upload');
        $a->due_at = now()->subMinute();
        $a->save();
        $this->post('/work/'.$a->id, ['audio' => false, 'body' => 'Too late'])->assertSessionHasErrors('body');
        $this->assertSame(0, Submission::count());
    }
}
