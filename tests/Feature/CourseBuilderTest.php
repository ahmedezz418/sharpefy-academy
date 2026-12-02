<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Program;
use App\Services\CourseBuilder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TeachingCase;

class CourseBuilderTest extends TeachingCase
{
    private function draft(string $template = 'guided'): Program
    {
        $admin = $this->account('admin');
        $this->actingAs($admin);

        return app(CourseBuilder::class)->create($admin, Department::first()->id, $template);
    }

    public function test_draft_autosave_has_conflict_detection_validation_and_policy_checks(): void
    {
        $p = $this->draft();
        $url = '/admin/course-builder/'.$p->id;
        $this->patchJson($url, ['revision' => 0, 'titles' => ['ar' => "عنوان\nكما كتب"]])->assertOk()->assertJsonPath('program.revision', 1);
        $this->assertSame("عنوان\nكما كتب", $p->fresh()->getTranslations('title')['ar']);
        $this->patchJson($url, ['revision' => 0, 'titles' => ['ar' => 'Lost']])->assertConflict();
        $this->patchJson($url, ['revision' => 1, 'state' => 'registration_open'])->assertUnprocessable();
        $this->patchJson($url, ['revision' => 1, 'titles' => ['ar' => ['bad']]])->assertUnprocessable();
        $this->actingAs($this->student)->getJson($url)->assertForbidden();
        $this->actingAs($this->teacher)->patchJson($url, ['revision' => 1])->assertForbidden();
        $this->assertSame(ProgramState::Draft, $p->fresh()->state);
    }

    public function test_tree_reorder_preserves_ids_and_rejects_missing_duplicate_or_foreign_lessons(): void
    {
        $p = $this->draft();
        $unit = CourseUnit::where('program_id', $p->id)->first();
        $lesson = $p->lessons()->first();
        $units = [['id' => $unit->id, 'titles' => ['ar' => 'وحدة'], 'lesson_ids' => [$lesson->id]], ['titles' => ['ar' => 'ثانية'], 'lesson_ids' => []]];
        $url = '/admin/course-builder/'.$p->id.'/structure';
        $this->postJson($url, ['revision' => 0, 'units' => $units])->assertOk()->assertJsonPath('program.revision', 1);
        $units[0]['lesson_ids'] = [$this->lesson()->id];
        $this->postJson($url, ['revision' => 1, 'units' => $units])->assertUnprocessable();
        $this->assertSame($unit->id, $lesson->fresh()->course_unit_id);
    }

    public function test_media_preview_and_duplicate_never_leak_teacher_notes_or_share_private_files(): void
    {
        $p = $this->draft();
        $p->update(['title' => ['ar' => 'عربي', 'en' => 'English', 'fr' => 'Français'], 'staff_notes' => ['secret' => 'TEACHER-ONLY']]);
        $lesson = $p->lessons()->first();
        $unit = CourseUnit::where('program_id', $p->id)->first();
        $url = '/admin/course-builder/'.$p->id;
        $data = ['revision' => 0, 'course_unit_id' => $unit->id, 'titles' => ['ar' => 'ملف'], 'kind' => 'file', 'status' => 'draft'];
        $this->postJson($url.'/lessons/'.$lesson->id, $data + ['upload' => UploadedFile::fake()->createWithContent('evil.pdf', '<?php echo 1;')])->assertUnprocessable();
        $this->post($url.'/lessons/'.$lesson->id, $data + ['upload' => UploadedFile::fake()->createWithContent('note.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")])->assertOk();
        $this->getJson($url.'/preview')->assertOk()->assertDontSee('TEACHER-ONLY')->assertJsonMissingPath('staff_notes')->assertJsonMissingPath('lessons.0.status');
        $copyId = $this->postJson($url.'/duplicate')->assertCreated()->json('program.id');
        $copy = Program::findOrFail($copyId);
        $this->assertSame($p->getTranslations('title'), $copy->getTranslations('title'));
        $this->assertNull($copy->staff_notes);
        $this->assertSame(1, $copy->lessons()->first()->files()->count());
        $originalFile = $lesson->files()->first();
        $copiedFile = $copy->lessons()->first()->files()->first();
        $this->assertNotSame($originalFile->path, $copiedFile->path);
        $this->assertSame(Storage::disk('learning')->get($originalFile->path), Storage::disk('learning')->get($copiedFile->path));
        $this->assertSame(ProgramState::Draft, $copy->state);
        $this->actingAs($this->student)->getJson($url.'/preview')->assertForbidden();
    }

    public function test_readiness_and_lifecycle_are_guarded_even_through_the_old_transition_door(): void
    {
        $p = $this->draft();
        $url = '/admin/course-builder/'.$p->id;
        $this->getJson($url)->assertJsonPath('readiness.ready', false);
        $this->postJson($url.'/transition', ['revision' => 0, 'action' => 'publish'])->assertUnprocessable();
        $this->postJson($url.'/transition', ['revision' => 0, 'action' => 'submit'])->assertOk();
        $this->patchJson($url, ['revision' => 1, 'titles' => ['ar' => 'غير مسموح']])->assertUnprocessable();
        $this->postJson($url.'/transition', ['revision' => 1, 'action' => 'approve'])->assertOk();
        $this->postJson('/admin/programs/'.$p->id.'/state', ['state' => 'registration_open'])->assertConflict();
        $this->postJson($url.'/transition', ['revision' => 2, 'action' => 'publish'])->assertUnprocessable();
        $this->assertSame(ProgramState::Approved, $p->fresh()->state);
        $this->expectException(ValidationException::class);
        $p->fresh()->transitionTo(ProgramState::RegistrationOpen);
    }

    public function test_ready_course_publishes_and_unpublishes_without_skipping_review(): void
    {
        $p = $this->draft();
        $p->fill(['title' => ['ar' => 'عنوان', 'en' => 'Title', 'fr' => 'Titre'], 'description' => ['ar' => 'وصف', 'en' => 'Description', 'fr' => 'Description'], 'sessions_count' => 1, 'minutes_per_session' => 45, 'weeks' => 1])->save();
        $unit = CourseUnit::where('program_id', $p->id)->first();
        $unit->update(['titles' => ['ar' => 'وحدة', 'en' => 'Unit', 'fr' => 'Unité']]);
        $lesson = $p->lessons()->first();
        $lesson->fill(['title' => ['ar' => 'درس', 'en' => 'Lesson', 'fr' => 'Leçon'], 'body' => '<p>Content</p>']);
        $lesson->status = 'published';
        $lesson->save();
        // Test-only owner decisions, never production seeds.
        $plan = $p->plans()->create(['name' => ['ar' => 'Test'], 'price_cents' => 100]);
        $circle = $p->cohorts()->create(['name' => 'Test', 'teacher_id' => $this->teacher->id, 'plan_id' => $plan->id, 'timezone' => 'UTC', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addWeek()->toDateString()]);
        $circle->sessions()->create(['number' => 1, 'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHour()]);
        $this->assertTrue(app(CourseBuilder::class)->readiness($p)['ready']);
        foreach (['submit', 'approve', 'publish', 'unpublish'] as $i => $action) {
            $this->postJson('/admin/course-builder/'.$p->id.'/transition', ['revision' => $i, 'action' => $action])->assertOk();
        }
        $this->assertSame(ProgramState::Approved, $p->fresh()->state);
        $enrolled = $this->student;
        $circle->enrollments()->create(['student_id' => $enrolled->id, 'status' => 'active']);
        $this->postJson('/admin/course-builder/'.$p->id.'/transition', ['revision' => 4, 'action' => 'revise'])->assertUnprocessable();
        $this->assertSame(ProgramState::Approved, $p->fresh()->state);
    }

    public function test_wizard_pricing_schedule_upload_limits_and_legacy_mutation_doors(): void
    {
        $p = $this->draft('blank');
        $url = '/admin/course-builder/'.$p->id;
        $this->getJson('/admin/course-builder/templates')->assertOk()->assertJsonCount(2, 'templates')->assertJsonStructure(['departments', 'teachers', 'timezones']);
        $this->patchJson($url, ['revision' => 0, 'sessions_count' => 2, 'minutes_per_session' => 45, 'weeks' => 2])->assertOk();
        $this->postJson($url.'/pricing', ['revision' => 1, 'names' => ['ar' => 'خطة'], 'sessions_per_month' => 4, 'group_size' => 6])->assertOk();
        $plan = $p->plans()->firstOrFail();
        $this->assertNull($plan->price_cents);
        $this->postJson($url.'/schedule', ['revision' => 2, 'name' => 'Circle', 'teacher_id' => $this->teacher->id, 'plan_id' => $plan->id,
            'capacity' => 6, 'timezone' => 'Europe/Paris', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addWeek()->toDateString()])->assertOk();
        $this->assertSame(2, $p->cohorts()->first()->sessions()->count());
        $this->withHeader('Accept', 'application/json')->post($url.'/cover', ['revision' => 3, 'upload' => UploadedFile::fake()->createWithContent('evil.png', '<?php echo 1;')])->assertUnprocessable();
        $this->post($url.'/cover', ['revision' => 3, 'upload' => UploadedFile::fake()->createWithContent('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='))])->assertOk();
        $this->get($url.'/cover')->assertOk();
        $this->putJson('/admin/programs/'.$p->id, ['titles' => ['ar' => 'Old editor']])->assertConflict();
        $this->postJson('/teaching/content/'.$p->id, ['titles' => ['ar' => 'Old editor'], 'kind' => 'text', 'status' => 'draft'])->assertConflict();
        $this->actingAs($this->student)->get($url.'/cover')->assertForbidden();
    }
}
