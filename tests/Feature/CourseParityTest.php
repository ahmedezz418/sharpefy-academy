<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\Category;
use App\Models\CourseUnit;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Program;
use App\Services\CourseBuilder;
use App\Services\EnrollmentService;
use App\Services\LearningAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TeachingCase;

class CourseParityTest extends TeachingCase
{
    private function draft(): Program
    {
        $this->actingAs($this->account('admin'));
        return app(CourseBuilder::class)->create(auth()->user(), $this->program->department_id, 'guided');
    }
    public function test_extras_use_revision_validation_and_draft_guards(): void
    {
        $p = $this->draft(); $url = '/admin/course-builder/'.$p->id.'/extras';
        $this->patchJson($url, ['revision' => 0, 'category_id' => Category::first()->id, 'tags' => ['arabic'], 'slug' => 'course-parity',
            'prerequisites' => [$this->program->code], 'access_days' => 30,
            'extras' => ['outcomes' => ['ar' => ['هدف'], 'en' => ['Outcome'], 'fr' => ['Objectif']],
                'faqs' => ['en' => [['question' => 'Question?', 'answer' => 'Answer']]], 'intro_video_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'co_teacher_ids' => [$this->teacher->id], 'related_program_ids' => [$this->program->id], 'meta_titles' => ['en' => 'SEO']]])->assertOk()->assertJsonPath('program.tags.0', 'arabic');
        $this->patchJson($url, ['revision' => 0, 'tags' => []])->assertConflict();
        $this->patchJson($url, ['revision' => 1, 'extras' => ['intro_video_url' => 'https://evil.test/embed']])->assertUnprocessable();
        $this->patchJson($url, ['revision' => 1, 'extras' => ['co_teacher_ids' => [$this->student->id]]])->assertUnprocessable();
        $this->patchJson($url, ['revision' => 1, 'extras' => ['staff_notes' => 'secret']])->assertUnprocessable();
        $this->patchJson($url, ['revision' => 1, 'prerequisites' => [$p->code]])->assertUnprocessable();
        $this->assertSame('course-parity', $p->fresh()->slug);
        $p->forceFill(['state' => ProgramState::InReview])->save();
        $this->patchJson($url, ['revision' => 1, 'tags' => []])->assertUnprocessable();
    }
    public function test_curriculum_references_are_course_scoped_quiz_off_and_previews_cannot_unlock_private_work(): void
    {
        $p = $this->draft(); $unit = CourseUnit::where('program_id', $p->id)->first();
        $data = ['revision' => 0, 'course_unit_id' => $unit->id, 'titles' => ['ar' => 'درس'], 'status' => 'published', 'kind' => 'assignment', 'assignment_id' => 999];
        $url = '/admin/course-builder/'.$p->id.'/lessons';
        $this->postJson($url, $data)->assertUnprocessable();
        $circle = $p->cohorts()->create(['name' => 'Test', 'teacher_id' => $this->teacher->id, 'timezone' => 'UTC', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addWeek()]);
        $assignment = \App\Models\Assignment::create(['cohort_id' => $circle->id, 'title' => 'Group work', 'instructions' => 'Private instructions']);
        $data['assignment_id'] = $assignment->id;
        $this->postJson($url, $data + ['free_preview' => true])->assertUnprocessable();
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, array_replace($data, ['revision' => 1, 'kind' => 'quiz', 'status' => 'published']))->assertUnprocessable();
        $this->postJson($url, array_replace($data, ['revision' => 1, 'kind' => 'quiz', 'status' => 'draft', 'assignment_id' => null]))->assertOk();
        $this->assertFalse(app(CourseBuilder::class)->readiness($p)['ready']);
    }
    public function test_multiple_attachments_are_independent_and_require_current_course_revision(): void
    {
        $p = $this->draft(); $lesson = $p->lessons()->first(); $url = '/admin/course-builder/'.$p->id.'/attachments/'.$lesson->id;
        $pdf = fn () => UploadedFile::fake()->createWithContent('note.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $this->post($url, ['revision' => 0, 'kind' => 'file', 'upload' => $pdf()])->assertOk();
        $this->post($url, ['revision' => 1, 'kind' => 'file', 'upload' => $pdf()])->assertOk();
        $this->assertSame(2, $lesson->files()->count());
        $this->withHeader('Accept', 'application/json')->post($url, ['revision' => 0, 'kind' => 'file', 'upload' => $pdf()])->assertConflict();
        $this->deleteJson($url.'/'.$lesson->files()->first()->id, ['revision' => 2])->assertOk();
        $this->assertSame(1, $lesson->files()->count());
        $this->postJson('/admin/course-builder/'.$p->id.'/lessons/'.$lesson->id, ['revision' => 3, 'course_unit_id' => $lesson->course_unit_id, 'titles' => ['ar' => 'درس'],
            'status' => 'published', 'kind' => 'text', 'body' => '<p>Preview</p>', 'duration_minutes' => 15, 'free_preview' => true])->assertOk();
        $this->assertTrue($lesson->fresh()->free_preview);
        $this->assertSame(15, $lesson->fresh()->duration_minutes);
    }
    public function test_prerequisites_require_completed_enrollment_for_student_and_admin(): void
    {
        $prerequisite = $this->draft();
        $this->program->update(['prerequisites' => [$prerequisite->code]]);
        $newStudent = $this->account('student');
        foreach ([false, true] as $admin) {
            try { app(EnrollmentService::class)->enroll($this->cohort, $newStudent, asAdmin: $admin); $this->fail('Prerequisite bypass'); }
            catch (ValidationException $e) { $this->assertArrayHasKey('enroll', $e->errors()); }
        }
        $this->assertFalse(Enrollment::where('student_id', $newStudent->id)->exists());
        $circle = $prerequisite->cohorts()->create(['name' => 'Prior', 'timezone' => 'UTC', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()]);
        $circle->enrollments()->create(['student_id' => $newStudent->id, 'status' => 'completed']);
        $this->assertSame('active', app(EnrollmentService::class)->enroll($this->cohort, $newStudent, asAdmin: true)->status);
    }
    public function test_optional_access_window_starts_on_activation_and_expiry_revokes_learning(): void
    {
        $this->program->update(['access_days' => 2]);
        $student = $this->account('student');
        $seat = app(EnrollmentService::class)->enroll($this->cohort, $student);
        $this->assertNull($seat->access_expires_at);
        $seat->status = 'active'; $seat->save();
        $expiry = $seat->fresh()->access_expires_at;
        $this->assertTrue($expiry->isFuture());
        $this->assertTrue(app(LearningAccess::class)->active($student, $this->program));
        $this->travel(3)->days();
        $this->assertFalse(app(LearningAccess::class)->active($student, $this->program));
        $seat->status = 'paused'; $seat->save(); $seat->status = 'active'; $seat->save();
        $this->assertTrue($expiry->equalTo($seat->fresh()->access_expires_at));
    }
}
