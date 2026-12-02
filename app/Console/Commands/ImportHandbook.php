<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Program;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Imports the 52 handbook programs (affidah/handbook/programs.json).
 *
 * Idempotent: a program is matched by its code. Re-running updates the handbook's own text but never
 * touches `state` or `waitlist_only`, which the admin owns. New programs always arrive as drafts.
 * Student-facing content and teacher-only material are stored in separate columns, and only the
 * first is ever sent to a student.
 */
class ImportHandbook extends Command
{
    protected $signature = 'afiidah:import-handbook {path? : programs.json} {--dry-run}';

    protected $description = 'Import or refresh the handbook programs as draft programs.';

    public function handle(): int
    {
        $path = $this->argument('path') ?: base_path('../affidah/handbook/programs.json');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $this->callSilent('db:seed', ['--class' => DepartmentSeeder::class, '--force' => true]);
        $departments = Department::all()->keyBy(fn ($d) => $d->getTranslation('name', 'ar'));

        $created = $updated = 0;
        foreach ($data['programs'] as $row) {
            $department = $departments->get($row['department']);
            if (! $department) {
                $this->error("Unknown department «{$row['department']}» in {$row['code']}.");

                return self::FAILURE;
            }

            $program = Program::firstOrNew(['code' => $row['code']]);
            $isNew = ! $program->exists;

            $program->fill([
                'slug' => Str::lower($row['code']),
                'department_id' => $department->id,
                'title' => ['ar' => $row['title_ar'], 'en' => $row['title_en'] ?? null, 'fr' => $row['title_fr'] ?? null],
                // Arabic only: the handbook has no en/fr descriptions and none are invented.
                'description' => ['ar' => implode("\n", $row['student_description'] ?? [])],
                'level' => $row['level'],
                'age_range' => $row['age'],
                'sessions_count' => $row['sessions'],
                'minutes_per_session' => $row['minutes_per_session'],
                'weeks' => $row['weeks'],
                'prerequisites' => $row['prerequisites'],
                'content' => $this->studentContent($row),
                'staff_notes' => $this->staffNotes($row),
            ]);

            if ($isNew) {
                $program->forceFill(['state' => 'draft']);
            }

            if ($this->option('dry-run')) {
                $isNew ? $created++ : $updated++;

                continue;
            }

            $dirty = $program->isDirty();
            $program->save();
            $isNew ? $created++ : ($dirty && $updated++);
        }

        $this->info(($this->option('dry-run') ? '[dry run] ' : '')."created {$created}, updated {$updated}, total ".count($data['programs']));

        return self::SUCCESS;
    }

    /** What a student may see: the unit lessons and the student_* assessment fields. */
    private function studentContent(array $row): array
    {
        return [
            'units' => array_map(fn ($u) => [
                'title' => $u['title'],
                'lessons' => array_map(fn ($l) => ['title' => $l['title'], 'content' => $l['content'] ?? ''], $u['lessons']),
            ], $row['units']),
            'mid_assessment' => $row['student_mid_assessment'] ?? [],
            'final_assessment' => $row['student_final_assessment'] ?? [],
            'assignment_followup' => $row['student_assignment_followup'] ?? '',
        ];
    }

    /** Keys, rubrics and teaching plans. Teachers and admins only. */
    private function staffNotes(array $row): array
    {
        return array_intersect_key($row, array_flip([
            'staff_only', 'header', 'admission', 'meetings_role', 'mid_assessment', 'final_assessment',
            'scale_decision', 'assignment_followup', 'prerequisite_text', 'pages',
        ]));
    }
}
