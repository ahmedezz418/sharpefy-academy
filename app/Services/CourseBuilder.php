<?php

namespace App\Services;

use App\Enums\ProgramState;
use App\Models\CourseUnit;
use App\Models\Lesson;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

class CourseBuilder
{
    private function invalid(string $key, string $message = 'invalid'): never
    {
        throw ValidationException::withMessages([$key => __('redesign.'.$message)]);
    }

    public function create(User $actor, int $department, string $template = 'blank'): Program
    {
        Gate::forUser($actor)->authorize('create', Program::class);

        return DB::transaction(function () use ($actor, $department, $template) {
            $program = new Program(['code' => 'D'.strtoupper(Str::random(12)), 'slug' => (string) Str::uuid(), 'department_id' => $department, 'title' => ['ar' => '']]);
            $program->category_id = \App\Models\Category::where('department_id', $department)->value('id');
            $program->builder_managed = true;
            $program->created_by = $actor->id;
            $program->save();
            if ($template === 'guided') {
                // Structure only: no invented educational copy, schedule or price.
                $unit = CourseUnit::create(['program_id' => $program->id, 'titles' => ['ar' => '', 'en' => '', 'fr' => ''], 'position' => 0]);
                $lesson = new Lesson(['program_id' => $program->id, 'title' => ['ar' => ''], 'kind' => 'text', 'position' => 0]);
                $lesson->course_unit_id = $unit->id;
                $lesson->save();
            }
            $this->audit($actor, $program, 'created');

            return $program->fresh();
        });
    }

    public function mutate(User $actor, Program $program, int $revision, callable $work, bool $draftOnly = true): Program
    {
        return DB::transaction(function () use ($actor, $program, $revision, $work, $draftOnly) {
            $current = Program::whereKey($program->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $current);
            abort_unless($current->builder_managed, 409, __('redesign.legacy_course'));
            abort_unless($current->builder_revision === $revision, 409, __('redesign.stale'));
            if ($draftOnly && $current->state !== ProgramState::Draft) {
                $this->invalid('state', 'draft_only');
            }
            $work($current);
            $current->builder_revision++;
            $current->save();
            $this->audit($actor, $current, 'saved');

            return $current->fresh();
        });
    }

    public function autosave(User $actor, Program $program, array $data): Program
    {
        return $this->mutate($actor, $program, $data['revision'], function ($p) use ($data) {
            foreach (['titles' => 'title', 'summaries' => 'summary', 'descriptions' => 'description'] as $input => $field) {
                if (array_key_exists($input, $data)) {
                    $p->setTranslations($field, array_map(fn ($v) => $v ?? '', $data[$input]));
                }
            }
            $p->fill(array_intersect_key($data, array_flip(['department_id', 'level', 'age_range', 'sessions_count', 'minutes_per_session', 'weeks'])));
        });
    }

    public function structure(User $actor, Program $program, array $data): Program
    {
        return $this->mutate($actor, $program, $data['revision'], function ($p) use ($data) {
            $existing = CourseUnit::where('program_id', $p->id)->pluck('id')->sort()->values()->all();
            $submitted = collect($data['units'])->pluck('id')->filter()->map(fn ($id) => (int) $id)->sort()->values()->all();
            if ($submitted !== $existing) {
                $this->invalid('units');
            }
            $ids = collect($data['units'])->pluck('lesson_ids')->flatten()->map(fn ($id) => (int) $id)->all();
            $actual = Lesson::where('program_id', $p->id)->pluck('id')->sort()->values()->all();
            $sorted = $ids;
            sort($sorted);
            if ($sorted !== $actual) {
                $this->invalid('units');
            }
            $position = 0;
            foreach ($data['units'] as $i => $row) {
                $unit = isset($row['id']) ? CourseUnit::where('program_id', $p->id)->findOrFail($row['id']) : new CourseUnit(['program_id' => $p->id]);
                $unit->fill(['titles' => $row['titles'], 'position' => $i])->save();
                foreach ($row['lesson_ids'] as $id) {
                    $lesson = Lesson::where('program_id', $p->id)->findOrFail($id);
                    $lesson->course_unit_id = $unit->id;
                    $lesson->position = $position++;
                    $lesson->unit = $row['titles']['ar'] ?? '';
                    $lesson->save();
                }
            }
        });
    }

    public function lesson(User $actor, Program $program, array $data, ?Lesson $lesson, ?UploadedFile $upload): Program
    {
        return $this->mutate($actor, $program, $data['revision'], function ($p) use ($data, $lesson, $upload) {
            $unit = CourseUnit::where('program_id', $p->id)->findOrFail($data['course_unit_id']);
            if ($lesson) {
                abort_unless($lesson->program_id === $p->id, 404);
            }
            $saved = app(ContentService::class)->save($p, array_merge($data, ['unit' => $unit->titles['ar'] ?? '']), $lesson, $upload);
            $saved->course_unit_id = $unit->id;
            $saved->save();
            app(CourseParity::class)->lessonFields($p, $saved, $data);
        });
    }

    public function cover(User $actor, Program $program, int $revision, UploadedFile $file): Program
    {
        $path = $file->store('covers', 'learning');
        try {
            return $this->mutate($actor, $program, $revision, function ($p) use ($path) {
                $old = $p->cover_path;
                $p->cover_path = $path;
                if ($old) {
                    DB::afterCommit(fn () => Storage::disk('learning')->delete($old));
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('learning')->delete($path);
            throw $e;
        }
    }

    public function readiness(Program $program): array
    {
        $missing = [];
        foreach (['title' => 'basics', 'description' => 'basics'] as $field => $step) {
            foreach (['ar', 'en', 'fr'] as $locale) {
                if (! filled($program->getTranslations($field)[$locale] ?? null)) {
                    $missing[] = ['key' => $field.'.'.$locale, 'step' => $step, 'message_key' => 'redesign.required'];
                }
            }
        }
        if (! $program->sessions_count || ! $program->minutes_per_session || ! $program->weeks) {
            $missing[] = ['key' => 'duration', 'step' => 'basics', 'message_key' => 'redesign.required'];
        }
        $lessons = Lesson::where('program_id', $program->id)->with('files')->get();
        if ($lessons->isEmpty()) {
            $missing[] = ['key' => 'lessons', 'step' => 'structure', 'message_key' => 'redesign.required'];
        }
        foreach ($lessons as $lesson) {
            $valid = $lesson->status === 'published' && match ($lesson->kind) {
                'text' => filled(trim(strip_tags($lesson->body ?? ''))),
                'video' => filled($lesson->video_url) || $lesson->files->isNotEmpty(),
                'session' => $lesson->class_session_id && \App\Models\ClassSession::whereKey($lesson->class_session_id)->whereHas('cohort', fn ($q) => $q->where('program_id', $program->id))->exists(),
                'assignment' => $lesson->assignment_id && \App\Models\Assignment::whereKey($lesson->assignment_id)->whereNull('student_id')->whereHas('cohort', fn ($q) => $q->where('program_id', $program->id))->exists(),
                'quiz' => $lesson->exam_id && \App\Models\Exam::whereKey($lesson->exam_id)->where('status','!=','draft')->whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->exists(),
                default => $lesson->files->isNotEmpty(),
            };
            foreach (['ar', 'en', 'fr'] as $locale) {
                $valid = $valid && filled($lesson->getTranslations('title')[$locale] ?? null);
            }
            if (! $valid || ! $lesson->course_unit_id) {
                $missing[] = ['key' => 'lesson.'.$lesson->id, 'step' => 'content', 'message_key' => 'redesign.required'];
            }
        }
        foreach (CourseUnit::where('program_id', $program->id)->get() as $unit) {
            if (collect(['ar', 'en', 'fr'])->contains(fn ($locale) => ! filled($unit->titles[$locale] ?? null))) {
                $missing[] = ['key' => 'unit.'.$unit->id, 'step' => 'structure', 'message_key' => 'redesign.required'];
            }
        }
        if (! $program->category_id || ! \App\Models\Category::whereKey($program->category_id)->where('active', true)->exists()) {
            $missing[] = ['key' => 'category_id', 'step' => 'basics', 'message_key' => 'redesign.required'];
        }
        foreach (['outcomes', 'requirements', 'audience', 'faqs', 'meta_titles', 'meta_descriptions'] as $field) {
            if (collect($program->extras[$field] ?? [])->filter()->isNotEmpty()) {
                foreach (['ar', 'en', 'fr'] as $locale) {
                    if (empty($program->extras[$field][$locale])) $missing[] = ['key' => $field.'.'.$locale, 'step' => str_starts_with($field, 'meta_') ? 'seo' : 'extras', 'message_key' => 'redesign.required'];
                }
            }
        }
        $circles = $program->cohorts()->where('status', 'planned')->with(['teacher', 'plan'])->withCount('sessions')->get();
        if ($circles->isEmpty()) {
            $missing[] = ['key' => 'circles', 'step' => 'schedule', 'message_key' => 'redesign.required'];
        }
        foreach ($circles as $circle) {
            if (! $circle->teacher?->isApproved() || ! $circle->teacher?->hasRole('teacher') || $circle->sessions_count < $program->sessions_count || $circle->start_date->isPast() && ! $circle->start_date->isToday()) {
                $missing[] = ['key' => 'circle.'.$circle->id, 'step' => 'schedule', 'message_key' => 'redesign.required'];
            }
            if (! $circle->plan || $circle->plan->program_id !== $program->id || ! $circle->plan->active || $circle->plan->price_cents === null || $circle->plan->currency !== 'EUR') {
                $missing[] = ['key' => 'plan.'.$circle->id, 'step' => 'pricing', 'message_key' => 'redesign.owner_price'];
            }
        }

        return ['ready' => $missing === [], 'missing' => $missing];
    }

    public function transition(User $actor, Program $program, int $revision, string $action): Program
    {
        Gate::forUser($actor)->authorize($action === 'submit' ? 'submit' : 'publish', $program);
        $target = match ($action) {
            'submit' => ProgramState::InReview, 'approve' => ProgramState::Approved, 'revise' => ProgramState::Draft,
            'publish' => ProgramState::RegistrationOpen, 'unpublish' => ProgramState::Approved,
        };

        return $this->mutate($actor, $program, $revision, function ($p) use ($target, $actor) {
            try {
                $p->transitionTo($target);
            } catch (\DomainException) {
                $this->invalid('action');
            }
            $this->audit($actor, $p, 'state.'.$target->value);
        }, false);
    }

    public function schedule(User $actor, Program $program, array $data): Program
    {
        Gate::forUser($actor)->authorize('publish', $program);

        return $this->mutate($actor, $program, $data['revision'], function ($p) use ($data) {
            $teacher = User::findOrFail($data['teacher_id']);
            if (! $teacher->isApproved() || ! $teacher->hasRole('teacher')) {
                $this->invalid('teacher_id');
            }
            if (! $p->sessions_count || ! $p->minutes_per_session) {
                $this->invalid('duration', 'required');
            }
            if (! empty($data['plan_id']) && ! $p->plans()->whereKey($data['plan_id'])->exists()) {
                $this->invalid('plan_id');
            }
            $circle = $p->cohorts()->create(array_intersect_key($data, array_flip(['name', 'teacher_id', 'plan_id', 'capacity', 'timezone', 'weekdays', 'start_time', 'start_date'])));
            $created = app(SessionScheduler::class)->generate($circle->load('program'));
            if ($created !== $p->sessions_count) {
                $this->invalid('weekdays');
            }
        });
    }

    public function pricing(User $actor, Program $program, array $data): Program
    {
        Gate::forUser($actor)->authorize('publish', $program);

        return $this->mutate($actor, $program, $data['revision'], function ($p) use ($data) {
            $p->plans()->create(['name' => $data['names'], 'price_cents' => $data['price_cents'] ?? null, 'currency' => 'EUR',
                'sessions_per_month' => $data['sessions_per_month'], 'group_size' => $data['group_size']]);
        });
    }

    public function duplicate(User $actor, Program $source): Program
    {
        Gate::forUser($actor)->authorize('create', Program::class);
        Gate::forUser($actor)->authorize('view', $source);

        $paths = [];
        try {
            return DB::transaction(function () use ($actor, $source, &$paths) {
                $source = Program::whereKey($source->id)->lockForUpdate()->firstOrFail();
                $p = $this->create($actor, $source->department_id);
                $p->fill($source->only(['level', 'age_range', 'sessions_count', 'minutes_per_session', 'weeks', 'prerequisites', 'content', 'category_id', 'tags', 'access_days']));
                foreach (['title', 'summary', 'description'] as $field) {
                    $p->setTranslations($field, $source->getTranslations($field));
                }
                if ($source->cover_path) {
                    $p->cover_path = $this->copyFile($source->cover_path, $paths);
                }
                $extras = $source->extras ?? [];
                unset($extras['academic_certificate']);
                if (! empty($extras['share_image_path'])) $extras['share_image_path'] = $this->copyFile($extras['share_image_path'], $paths);
                $extras['gallery_paths'] = array_map(fn ($path) => $this->copyFile($path, $paths), $extras['gallery_paths'] ?? []);
                $p->extras = $extras;
                $p->save(); // No staff notes, prices, seats, schedules or progress are copied.
                $units = [];
                foreach (CourseUnit::where('program_id', $source->id)->orderBy('position')->get() as $unit) {
                    $units[$unit->id] = CourseUnit::create(['program_id' => $p->id, 'titles' => $unit->titles, 'position' => $unit->position])->id;
                }
                foreach ($source->lessons()->with('files')->get() as $lesson) {
                    $copy = new Lesson($lesson->only(['kind', 'body', 'video_url', 'position', 'unit']));
                    $copy->setTranslations('title', $lesson->getTranslations('title'));
                    $copy->program_id = $p->id;
                    $copy->course_unit_id = $units[$lesson->course_unit_id] ?? null;
                    $copy->duration_minutes = $lesson->duration_minutes;
                    $copy->free_preview = $lesson->free_preview;
                    $copy->save(); // References to the original course's sessions/assignments are deliberately cleared. Lessons remain drafts until explicitly reviewed.
                    foreach ($lesson->files as $file) {
                        $copy->files()->create($file->only(['name', 'mime', 'bytes']) + ['path' => $this->copyFile($file->path, $paths)]);
                    }
                }
                $this->audit($actor, $p, 'duplicated');

                return $p;
            });
        } catch (\Throwable $e) {
            Storage::disk('learning')->delete($paths);
            throw $e;
        }
    }

    private function copyFile(string $source, array &$paths): string
    {
        abort_if(str_contains($source, '..') || str_contains($source, ':') || str_contains($source, '\\') || str_starts_with($source, '/'), 500);
        $destination = 'copies/'.Str::uuid();
        if (! Storage::disk('learning')->copy($source, $destination)) {
            throw new \RuntimeException('Private media could not be copied.');
        }
        $paths[] = $destination;

        return $destination;
    }

    public function preview(Program $program): array
    {
        return ['id' => $program->id, 'titles' => $program->getTranslations('title'), 'summaries' => $program->getTranslations('summary'),
            'descriptions' => $program->getTranslations('description'),
            // Builder-only endpoint, student field allowlist, drafts shown explicitly. Never assign a real student's identity.
            'lessons' => array_map(fn ($row) => array_diff_key($row, array_flip(['titles', 'status', 'course_unit_id'])), app(ContentService::class)->rows($program, drafts: true))];
    }

    public function data(Program $program): array
    {
        return ['program' => ['id' => $program->id, 'code' => $program->code, 'managed' => $program->builder_managed, 'revision' => $program->builder_revision, 'state' => $program->state->value,
            'created_by' => $program->created_by, 'category_id' => $program->category_id, 'tags' => $program->tags ?? [], 'prerequisites' => $program->prerequisites ?? [], 'access_days' => $program->access_days,
            'slug' => $program->slug, 'extras' => array_diff_key($program->extras ?? [], array_flip(['share_image_path', 'gallery_paths'])),
            'share_image_url' => ! empty($program->extras['share_image_path']) ? '/admin/course-builder/'.$program->id.'/images/share_image' : null,
            'gallery_urls' => array_map(fn ($i) => '/admin/course-builder/'.$program->id.'/images/gallery/'.$i, array_keys($program->extras['gallery_paths'] ?? [])),
            'department_id' => $program->department_id, 'titles' => $program->getTranslations('title'), 'summaries' => $program->getTranslations('summary'), 'descriptions' => $program->getTranslations('description'),
            'level' => $program->level, 'age_range' => $program->age_range, 'sessions_count' => $program->sessions_count, 'minutes_per_session' => $program->minutes_per_session, 'weeks' => $program->weeks,
            'cover_url' => $program->cover_path ? '/admin/course-builder/'.$program->id.'/cover' : null],
            'units' => CourseUnit::where('program_id', $program->id)->orderBy('position')->get(['id', 'titles', 'position']),
            'circles' => $program->cohorts()->get(['id', 'name', 'teacher_id', 'plan_id', 'capacity', 'timezone', 'weekdays', 'start_time', 'start_date', 'status']),
            'plans' => $program->plans()->get()->map(fn ($plan) => ['id' => $plan->id, 'names' => $plan->getTranslations('name'), 'price_cents' => $plan->price_cents,
                'currency' => $plan->currency, 'sessions_per_month' => $plan->sessions_per_month, 'group_size' => $plan->group_size, 'active' => $plan->active])->all(),
            'lessons' => app(ContentService::class)->rows($program, drafts: true), 'readiness' => $this->readiness($program),
            'upload_limits' => ['file_kb' => config('learning.file_max_kb'), 'video_kb' => config('learning.video_max_kb'), 'cover_kb' => 2048],
            'activity' => Activity::forSubject($program)->where('log_name', 'course_builder')->latest('id')->limit(20)->get(['id', 'event', 'created_at'])];
    }

    private function audit(User $actor, Program $program, string $event): void
    {
        activity('course_builder')->causedBy($actor)->performedOn($program)->event('course.'.$event)->log('course.'.$event);
    }
}
