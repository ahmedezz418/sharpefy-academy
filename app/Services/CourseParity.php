<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Category;
use App\Models\ClassSession;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CourseParity
{
    private function invalid(string $key): never { throw ValidationException::withMessages([$key => __('discovery.invalid')]); }

    public function extras(User $actor, Program $p, array $data): Program
    {
        return app(CourseBuilder::class)->mutate($actor, $p, $data['revision'], function ($p) use ($data) {
            if (isset($data['category_id'])) Category::whereKey($data['category_id'])->where('active', true)->lockForUpdate()->firstOrFail();
            foreach ($data['extras']['co_teacher_ids'] ?? [] as $id) {
                $teacher = User::findOrFail($id);
                if (! $teacher->isApproved() || ! $teacher->hasRole('teacher') || $teacher->isChild()) $this->invalid('extras.co_teacher_ids');
            }
            if (in_array($p->id, $data['extras']['related_program_ids'] ?? [], true)) $this->invalid('extras.related_program_ids');
            if (isset($data['prerequisites'])) {
                $walk = function ($codes, $seen = []) use (&$walk, $p) {
                    foreach ($codes as $code) {
                        if ($code === $p->code || in_array($code, $seen, true)) $this->invalid('prerequisites');
                        $prior = Program::where('code', $code)->firstOrFail();
                        $walk($prior->prerequisites ?? [], [...$seen, $code]);
                    }
                };
                $walk($data['prerequisites']);
            }
            $p->fill(array_intersect_key($data, array_flip(['category_id', 'slug', 'tags', 'prerequisites', 'access_days'])));
            if (isset($data['extras'])) $p->extras = array_replace($p->extras ?? [], $data['extras']);
        });
    }

    public function lessonFields(Program $p, Lesson $lesson, array $data): void
    {
        $kind = $lesson->kind;
        $session = $data['class_session_id'] ?? null; $assignment = $data['assignment_id'] ?? null;
        if ($kind === 'session' && ! ClassSession::whereKey($session)->whereHas('cohort', fn ($q) => $q->where('program_id', $p->id))->exists()) $this->invalid('class_session_id');
        if ($kind === 'assignment' && ! Assignment::whereKey($assignment)->whereNull('student_id')->whereHas('cohort', fn ($q) => $q->where('program_id', $p->id))->exists()) $this->invalid('assignment_id');
        if ($kind === 'quiz' && $lesson->status !== 'draft' && !\App\Models\Exam::whereKey($data['exam_id'] ?? $lesson->exam_id)->where('status','!=','draft')->whereHas('cohort',fn($q)=>$q->where('program_id',$p->id))->exists()) $this->invalid('exam_id');
        if (isset($data['exam_id'])) { if(!\App\Models\Exam::whereKey($data['exam_id'])->whereHas('cohort',fn($q)=>$q->where('program_id',$p->id))->exists()) $this->invalid('exam_id'); $lesson->exam_id=$data['exam_id']; }
        if (($data['free_preview'] ?? false) && in_array($kind, ['session', 'assignment', 'quiz'])) $this->invalid('free_preview');
        $lesson->class_session_id = $kind === 'session' ? $session : null;
        $lesson->assignment_id = $kind === 'assignment' ? $assignment : null;
        if (array_key_exists('duration_minutes', $data)) $lesson->duration_minutes = $data['duration_minutes'];
        if (array_key_exists('free_preview', $data)) $lesson->free_preview = $data['free_preview'];
        if (in_array($kind, ['session', 'assignment', 'quiz'])) $lesson->free_preview = false;
        if (\App\Models\LessonGate::where('lesson_id',$lesson->id)->exists()) $lesson->free_preview=false;
        $lesson->save();
    }

    public function attachment(User $actor, Program $p, Lesson $lesson, int $revision, ?UploadedFile $upload = null, ?LessonFile $file = null): Program
    {
        $path = $upload?->store('attachments', 'learning');
        try {
            return app(CourseBuilder::class)->mutate($actor, $p, $revision, function ($p) use ($lesson, $upload, $path, $file) {
                abort_unless($lesson->program_id === $p->id, 404);
                if ($file) {
                    abort_unless($file->lesson_id === $lesson->id, 404);
                    $file->delete(); DB::afterCommit(fn () => Storage::disk('learning')->delete($file->path));
                } else {
                    if ($lesson->files()->count() >= 20) $this->invalid('upload');
                    $lesson->files()->create(['path' => $path, 'name' => mb_substr(basename($upload->getClientOriginalName()), 0, 255), 'mime' => (new \finfo(FILEINFO_MIME_TYPE))->file($upload->getPathname()), 'bytes' => $upload->getSize()]);
                }
            });
        } catch (\Throwable $e) { if ($path) Storage::disk('learning')->delete($path); throw $e; }
    }

    public function image(User $actor, Program $p, int $revision, string $slot, UploadedFile $file): Program
    {
        $path = $file->store('course-images', 'learning');
        try {
            return app(CourseBuilder::class)->mutate($actor, $p, $revision, function ($p) use ($path, $slot) {
                $extras = $p->extras ?? [];
                if ($slot === 'gallery') {
                    if (count($extras['gallery_paths'] ?? []) >= 10) $this->invalid('upload');
                    $extras['gallery_paths'][] = $path;
                } else {
                    if ($old = $extras['share_image_path'] ?? null) DB::afterCommit(fn () => Storage::disk('learning')->delete($old));
                    $extras['share_image_path'] = $path;
                }
                $p->extras = $extras;
            });
        } catch (\Throwable $e) { Storage::disk('learning')->delete($path); throw $e; }
    }
}
