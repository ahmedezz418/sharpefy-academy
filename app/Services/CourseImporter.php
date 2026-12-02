<?php

namespace App\Services;

use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CourseImporter
{
    public function run(User $actor, string $path, ?string $assets = null, array $mapping = [], bool $dryRun = true): array
    {
        Gate::forUser($actor)->authorize('create', Program::class);
        $reader = app(CourseImportReader::class);
        $rows = $reader->rows($path);
        $prepared = $report = $codes = [];
        foreach ($rows as $index => $source) {
            $errors = [];
            $row = [];
            try {
                if (! is_array($source)) {
                    throw new \InvalidArgumentException('Course must be an object.');
                }
                $row = $source;
                foreach ($mapping as $canonical => $column) {
                    $row[$canonical] = $source[$column] ?? null;
                    if ($canonical !== $column) {
                        unset($row[$column]);
                    }
                }
                $allowed = ['code', 'department', 'sessions_count', 'minutes_per_session', 'weeks', 'cover', 'units'];
                foreach (['ar', 'en', 'fr'] as $locale) {
                    foreach (['title', 'summary', 'description'] as $field) {
                        $allowed[] = $field.'_'.$locale;
                    }
                }
                if (array_diff(array_keys($row), $allowed)) {
                    throw new \InvalidArgumentException('Unknown/unmapped columns (prices, state and staff notes are never imported).');
                }
                $validator = Validator::make($row, [
                    'code' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:programs,code'],
                    'department' => ['required', 'string', 'exists:departments,slug'],
                    'sessions_count' => ['nullable', 'integer', 'min:0', 'max:500'], 'minutes_per_session' => ['nullable', 'integer', 'min:0', 'max:480'], 'weeks' => ['nullable', 'integer', 'min:0', 'max:104'],
                    'title_ar' => ['required', 'string', 'max:255'], 'title_en' => ['nullable', 'string', 'max:255'], 'title_fr' => ['nullable', 'string', 'max:255'],
                    'summary_ar' => ['nullable', 'string', 'max:3000'], 'summary_en' => ['nullable', 'string', 'max:3000'], 'summary_fr' => ['nullable', 'string', 'max:3000'],
                    'description_ar' => ['nullable', 'string', 'max:20000'], 'description_en' => ['nullable', 'string', 'max:20000'], 'description_fr' => ['nullable', 'string', 'max:20000'],
                    'cover' => ['nullable', 'string', 'max:255'], 'units' => ['nullable', 'array', 'max:100'],
                    'units.*' => ['array:titles,lessons'], 'units.*.titles' => ['required', 'array:ar,en,fr'], 'units.*.titles.*' => ['nullable', 'string', 'max:255'],
                    'units.*.lessons' => ['required', 'array', 'max:100'], 'units.*.lessons.*' => ['array:titles,body'],
                    'units.*.lessons.*.titles' => ['required', 'array:ar,en,fr'], 'units.*.lessons.*.titles.ar' => ['required', 'string', 'max:255'],
                    'units.*.lessons.*.titles.*' => ['nullable', 'string', 'max:255'], 'units.*.lessons.*.body' => ['required', 'string', 'max:100000'],
                ]);
                $validator->validate();
                $normalizedCode = strtolower($row['code']);
                if (Program::whereRaw('LOWER(code) = ?', [$normalizedCode])->exists()) {
                    throw new \InvalidArgumentException('Course code already exists.');
                }
                if (in_array($normalizedCode, $codes, true)) {
                    throw new \InvalidArgumentException('Duplicate course code in batch.');
                }
                $codes[] = $normalizedCode;
                $image = filled($row['cover'] ?? null) ? $reader->image($assets, $row['cover']) : null;
                $prepared[] = [$row, $image];
            } catch (\Throwable $e) {
                $errors[] = $e instanceof ValidationException ? $e->errors() : $e->getMessage();
            }
            $report[] = ['row' => $index + 1, 'code' => $row['code'] ?? null, 'valid' => $errors === [], 'errors' => $errors];
        }
        $valid = ! collect($report)->contains('valid', false);
        $result = ['dry_run' => $dryRun, 'valid' => $valid, 'mapping' => $mapping, 'rows' => $report, 'created' => []];
        if ($dryRun || ! $valid) {
            return $result;
        }
        $paths = [];
        try {
            $result['created'] = DB::transaction(function () use ($prepared, $actor, &$paths) {
                $ids = [];
                foreach ($prepared as [$row, $image]) {
                    $p = app(CourseBuilder::class)->create($actor, Department::where('slug', $row['department'])->firstOrFail()->id);
                    $p->code = $row['code'];
                    foreach (['title', 'summary', 'description'] as $field) {
                        $p->setTranslations($field, collect(['ar', 'en', 'fr'])->mapWithKeys(fn ($locale) => [$locale => $row[$field.'_'.$locale] ?? ''])->all());
                    }
                    foreach (['sessions_count', 'minutes_per_session', 'weeks'] as $field) {
                        $p->$field = ($row[$field] ?? 0) ?: 0;
                    }
                    if ($image) {
                        $path = 'covers/'.Str::uuid().'.'.match ((new \finfo(FILEINFO_MIME_TYPE))->buffer($image)) {
                            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'
                        };
                        Storage::disk('learning')->put($path, $image);
                        $paths[] = $path;
                        $p->cover_path = $path;
                    }
                    $p->save();
                    foreach ($row['units'] ?? [] as $i => $unit) {
                        $u = CourseUnit::create(['program_id' => $p->id, 'titles' => $unit['titles'], 'position' => $i]);
                        foreach ($unit['lessons'] as $lesson) {
                            $saved = app(ContentService::class)->save($p, ['titles' => $lesson['titles'], 'unit' => $unit['titles']['ar'] ?? '', 'body' => $lesson['body'], 'kind' => 'text', 'status' => 'draft']);
                            $saved->course_unit_id = $u->id;
                            $saved->save();
                        }
                    }
                    activity('course_builder')->causedBy($actor)->performedOn($p)->event('course.imported')->log('course.imported');
                    $ids[] = $p->id;
                }

                return $ids;
            });
        } catch (\Throwable $e) {
            Storage::disk('learning')->delete($paths);
            throw $e;
        }

        return $result;
    }
}
