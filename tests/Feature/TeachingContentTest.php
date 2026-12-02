<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\LessonFile;
use App\Services\ContentService;
use App\Support\LessonHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TeachingCase;

class TeachingContentTest extends TeachingCase
{
    public function test_content_and_handbook_are_ordered_without_teacher_material_and_progress_is_owned(): void
    {
        $lesson = $this->lesson();
        $this->lesson(['status' => 'draft', 'body' => 'DRAFT-SECRET']);
        $response = $this->actingAs($this->student)->get('/learning')->assertOk()->assertInertia(fn ($p) => $p->has('programs.0.lessons', 2)->where('programs.0.lessons.0.title', 'Handbook'));
        $response->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('DRAFT-SECRET');
        $this->post('/learning/'.$this->program->id.'/progress', ['key' => 'lesson-'.$lesson->id, 'done' => true])->assertRedirect();
        $this->get('/learning')->assertInertia(fn ($p) => $p->where('programs.0.lessons.1.done', true));
        $this->actingAs($this->account('student'))->post('/learning/'.$this->program->id.'/progress', ['key' => 'lesson-'.$lesson->id, 'done' => true])->assertForbidden();
    }

    public function test_only_assigned_teachers_or_staff_manage_lessons_and_reorder_is_scoped(): void
    {
        $a = $this->lesson();
        $b = $this->lesson();
        $this->actingAs($this->teacher)->post('/teaching/content/'.$this->program->id.'/reorder', ['ids' => [$b->id, $a->id]])->assertRedirect();
        $this->assertLessThan($a->fresh()->position, $b->fresh()->position);
        $this->post('/teaching/content/'.$this->program->id.'/reorder', ['ids' => [$a->id]])->assertUnprocessable();
        $this->actingAs($this->account('teacher'))->get('/teaching/content/'.$this->program->id)->assertForbidden();
        $this->actingAs($this->student)->get('/teaching/content/'.$this->program->id)->assertForbidden();
        $this->actingAs($this->account('admin'))->get('/teaching/content/'.$this->program->id)->assertOk();
    }

    public function test_uploads_use_real_mime_size_and_private_signed_authorization_even_after_seat_is_paused(): void
    {
        $data = ['titles' => ['ar' => 'PDF'], 'kind' => 'file', 'status' => 'published'];
        $this->actingAs($this->teacher)->post('/teaching/content/'.$this->program->id, $data + ['upload' => UploadedFile::fake()->createWithContent('evil.pdf', '<?php echo 1;')])->assertSessionHasErrors('upload');
        config(['learning.file_max_kb' => 1]);
        $this->post('/teaching/content/'.$this->program->id, $data + ['upload' => UploadedFile::fake()->createWithContent('large.pdf', '%PDF-1.4 '.str_repeat('a', 2048))])->assertSessionHasErrors('upload');
        config(['learning.file_max_kb' => 10240]);
        $this->post('/teaching/content/'.$this->program->id, $data + ['upload' => UploadedFile::fake()->createWithContent('lesson.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")])->assertSessionHasNoErrors();
        $file = LessonFile::firstOrFail();
        Storage::disk('learning')->assertExists($file->path);
        $url = URL::temporarySignedRoute('learning.file', now()->addMinutes(5), ['file' => $file->id]);
        $this->actingAs($this->student)->get('/learning/files/'.$file->id)->assertForbidden();
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->withHeader('Range', 'bytes=0-3')->get($url)->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-3/'.$file->bytes);
        $this->flushHeaders();
        Enrollment::where('student_id', $this->student->id)->update(['status' => 'paused']);
        $this->get($url)->assertForbidden();
        $this->get('/learning')->assertInertia(fn ($p) => $p->has('programs', 0));
    }

    public function test_rich_text_and_video_links_cannot_execute_in_the_student_screen(): void
    {
        $l = $this->lesson(['body' => '<p onclick="alert(1)">Safe<script>SECRET-SCRIPT</script><img src=x onerror=alert(1)><strong>bold</strong></p>']);
        $this->assertSame('<p>Safe<strong>bold</strong></p>', $l->body);
        $this->assertSame('<div>First line</div><div>Second line</div>', LessonHtml::clean('<div>First line</div><div>Second line</div>'));
        $this->actingAs($this->teacher)->post('/teaching/content/'.$this->program->id, ['titles' => ['ar' => 'V'], 'kind' => 'video', 'status' => 'published', 'video_url' => 'https://youtube.com.evil.test/embed/1'])->assertSessionHasErrors('video_url');
    }

    public function test_guardian_reads_only_their_child_and_never_modifies_progress(): void
    {
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $this->lesson();
        $this->actingAs($guardian)->get('/learning?student_id='.$this->student->id)->assertOk()->assertDontSee('SECRET-ANSWER-KEY');
        $this->get('/learning?student_id='.$this->account('student')->id)->assertNotFound();
        $this->post('/learning/'.$this->program->id.'/progress', ['key' => 'handbook-0-0', 'done' => true])->assertForbidden();
    }

    public function test_signed_file_expiry_and_guardian_authorization_cannot_be_bypassed(): void
    {
        $file = UploadedFile::fake()->createWithContent('note.txt', 'Student document');
        $lesson = app(ContentService::class)->save($this->program, ['titles' => ['ar' => 'ملف'], 'kind' => 'file', 'status' => 'published'], upload: $file);
        $record = $lesson->files()->firstOrFail();
        $this->assertFalse(str_starts_with(Storage::disk('learning')->path($record->path), public_path()));
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $url = URL::temporarySignedRoute('learning.file', now()->addMinute(), ['file' => $record->id, 'student_id' => $this->student->id]);
        $this->actingAs($guardian)->get($url)->assertOk();
        $this->actingAs($this->account('guardian'))->get($url)->assertNotFound();
        $this->travel(2)->minutes();
        $this->actingAs($guardian)->get($url)->assertForbidden();
    }

    public function test_a_guardian_without_children_gets_an_empty_learning_screen(): void
    {
        $this->actingAs($this->account('guardian'))->get('/learning')->assertOk()->assertInertia(fn ($p) => $p->has('programs', 0)->has('students', 0));
    }

    public function test_php_post_limit_has_a_clear_localized_413_response(): void
    {
        $this->actingAs($this->teacher)->withServerVariables(['CONTENT_LENGTH' => 100 * 1024 * 1024])
            ->post('/teaching/content/'.$this->program->id)->assertStatus(413)->assertSee(__('learning.too_large'));
    }
}
