<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Program;
use App\Models\User;
use App\Support\LessonHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class ContentService
{
    public function save(Program $program, array $data, ?Lesson $lesson = null, ?UploadedFile $upload = null): Lesson
    {
        if($program->programme_type) $program->forceFill(['content_approved_at'=>null])->save();
        $lesson ??= new Lesson(['program_id' => $program->id, 'position' => (int) Lesson::where('program_id', $program->id)->max('position') + 1]);
        $hasFile = $lesson->exists && $lesson->kind === $data['kind'] && $lesson->files()->exists();
        if (in_array($data['kind'], ['file', 'audio', 'video']) && ! $upload && ! $hasFile && ! ($data['kind'] === 'video' && filled($data['video_url'] ?? null))) {
            throw ValidationException::withMessages(['upload' => __('learning.file_required')]);
        }
        $path = $upload?->store('lessons', 'learning');
        try {
            return DB::transaction(function () use ($data, $lesson, $upload, $path) {
                $lesson->fill(['title' => array_filter($data['titles']), 'kind' => $data['kind'], 'unit' => $data['unit'] ?? null,
                    'body' => LessonHtml::clean($data['body'] ?? ''), 'video_url' => $data['kind'] === 'video' ? ($data['video_url'] ?? null) : null]);
                $lesson->status = $data['status'];
                $lesson->save();
                if ($upload || $lesson->wasChanged('kind') || ($lesson->kind === 'video' && filled($lesson->video_url))) {
                    $old = $lesson->files()->get();
                    $lesson->files()->delete();
                    if ($upload) {
                        $lesson->files()->create(['path' => $path, 'name' => mb_substr(basename($upload->getClientOriginalName()), 0, 255),
                            'mime' => (new \finfo(FILEINFO_MIME_TYPE))->file($upload->getPathname()), 'bytes' => $upload->getSize()]);
                    }
                    DB::afterCommit(fn () => $old->each(fn ($f) => Storage::disk('learning')->delete($f->path)));
                }

                return $lesson;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('learning')->delete($path);
            }
            throw $e;
        }
    }

    public function rows(Program $program, ?User $student = null, bool $drafts = false): array
    {
        $done = $student ? ($program->relationLoaded('lessonProgress') ? $program->lessonProgress->whereNotNull('completed_at')->pluck('lesson_key')->all()
            : LessonProgress::where('program_id', $program->id)->where('student_id', $student->id)->whereNotNull('completed_at')->pluck('lesson_key')->all()) : [];
        $rows = [];
        foreach (($program->content['units'] ?? []) as $u => $unit) {
            foreach (($unit['lessons'] ?? []) as $l => $lesson) {
                $key = "handbook-{$u}-{$l}";
                // Whitelist only student content. Do not serialize a program or arbitrary handbook keys.
                $rows[] = ['key' => $key, 'title' => $lesson['title'] ?? '', 'unit' => $unit['title'] ?? '', 'kind' => 'text',
                    'body' => nl2br(e(is_string($lesson['content'] ?? null) ? $lesson['content'] : '')), 'files' => [], 'video_url' => null,
                    'done' => in_array($key, $done, true)];
            }
        }
        $lessons = $program->relationLoaded('lessons') ? $program->lessons : Lesson::where('program_id', $program->id)->when(! $drafts, fn ($q) => $q->where('status', 'published'))
            ->with(['files', 'courseUnit'])->orderBy('position')->orderBy('id')->get();
        foreach ($lessons as $lesson) {
            $key = 'lesson-'.$lesson->id;
            $rows[] = ['key' => $key, 'id' => $lesson->id, 'title' => $lesson->title, 'unit' => $lesson->course_unit_id ? ($lesson->courseUnit?->titles[app()->getLocale()] ?? '') : $lesson->unit, 'kind' => $lesson->kind,
                'exam_id' => $lesson->exam_id, 'duration_minutes' => $lesson->duration_minutes, 'free_preview' => $lesson->free_preview,
                ...($drafts ? ['course_unit_id' => $lesson->course_unit_id, 'class_session_id' => $lesson->class_session_id, 'assignment_id' => $lesson->assignment_id] : []),
                'titles' => $drafts ? $lesson->getTranslations('title') : null, 'status' => $drafts ? $lesson->status : null,
                'body' => $lesson->body, 'video_url' => $lesson->video_url, 'embed_url' => $this->embed($lesson->video_url), 'done' => in_array($key, $done, true),
                'files' => $lesson->files->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'mime' => $f->mime,
                    'url' => URL::temporarySignedRoute('learning.file', now()->addMinutes(30), array_filter(['file' => $f->id, 'student_id' => $student?->id]))])->all()];
        }

        if ($student && !$drafts) {
            $gated=\App\Models\LessonGate::whereIn('lesson_id',$lessons->pluck('id'))->pluck('lesson_id')->all();
            foreach ($rows as &$row) {
                if (empty($row['id'])) continue;
                $lesson = $lessons->firstWhere('id', $row['id']);
                $reasons = in_array($lesson->id,$gated,true) ? app(LessonProgression::class)->reasons($lesson, $student) : [];
                $row['locked'] = count($reasons) > 0; $row['lock_reasons'] = $reasons;
                if ($row['locked']) { $row['body']=''; $row['video_url']=null; $row['embed_url']=null; $row['files']=[]; $row['exam_id']=null; }
            }
            unset($row);
        }
        return $rows;
    }

    private function embed(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
        if (in_array($host, ['www.youtube.com', 'youtube.com', 'youtu.be'])) {
            $id = $host === 'youtu.be' ? trim($path, '/') : ($query['v'] ?? (str_starts_with($path, '/embed/') ? substr($path, 7) : ''));

            return is_string($id) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) ? 'https://www.youtube-nocookie.com/embed/'.$id : null;
        }
        if (in_array($host, ['vimeo.com', 'player.vimeo.com']) && preg_match('~^/(?:video/)?([0-9]+)$~', $path, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }
        if ($host === 'iframe.mediadelivery.net' && preg_match('~^/embed/[0-9]+/[a-zA-Z0-9-]+$~', $path)) {
            return 'https://iframe.mediadelivery.net'.$path;
        }

        return null;
    }

    public function progress(Program $program, User $student, string $key, bool $done): void
    {
        abort_unless(collect($this->rows($program, $student))->contains('key', $key), 404);
        if (str_starts_with($key,'lesson-')) { $lesson=Lesson::where('program_id',$program->id)->findOrFail((int)substr($key,7)); abort_if(app(LessonProgression::class)->reasons($lesson,$student),403);
            if($done && $lesson->kind==='quiz') abort_unless($lesson->exam_id && \App\Models\ExamAttempt::where('exam_id',$lesson->exam_id)->where('student_id',$student->id)->where('passed',true)->exists(),403);
        }
        LessonProgress::updateOrCreate(['program_id' => $program->id, 'student_id' => $student->id, 'lesson_key' => $key],
            ['completed_at' => $done ? now() : null]);
    }

    public function reorder(Program $program, array $ids): void
    {
        $actual = Lesson::where('program_id', $program->id)->pluck('id')->sort()->values()->all();
        $sorted = $ids;
        sort($sorted);
        abort_unless($sorted === $actual, 422);
        DB::transaction(function () use ($ids, $program) {
            foreach ($ids as $i => $id) {
                Lesson::where('program_id', $program->id)->whereKey($id)->update(['position' => $i]);
            }
        });
    }
}
