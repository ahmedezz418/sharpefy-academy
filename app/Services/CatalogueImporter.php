<?php

namespace App\Services;

use App\Enums\ProgramState;
use App\Models\{Category, Department, Program};
use Database\Seeders\DepartmentSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{DB, Validator};

class CatalogueImporter
{
    public function run(bool $dryRun = true): array
    {
        $data = json_decode(file_get_contents(base_path('data/catalogue/programs.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->validate($data);
        // Dry-run uses the exact same planner/state transitions in a rolled-back transaction.
        // Disable observers so even cache revisions remain unchanged.
        if ($dryRun) return Model::withoutEvents(fn () => $this->transaction($data, true));
        return $this->transaction($data, false);
    }

    public function validate(array $data): void
    {
        Validator::make($data, [
            'source_sha256' => ['required', 'string', 'size:64'], 'programs' => ['required', 'array', 'size:58'],
            'programs.*.code' => ['required', 'distinct', 'regex:/^(AR|QR|QS|ST|HD|FQ|SN|SR|AQ|MQ)[0-9]{2}$/'],
            'programs.*.page' => ['required', 'integer', 'between:10,73'], 'programs.*.title.ar' => ['required', 'string', 'max:255'],
            'programs.*.units' => ['required', 'array', 'size:4'], 'programs.*.units.*.title' => ['required', 'string'], 'programs.*.units.*.summary' => ['required', 'string'],
            'programs.*.category_slug' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('catalogue.categories')))],
            'programs.*.summary' => ['required', 'string'], 'programs.*.audience' => ['required', 'string'], 'programs.*.reference_time' => ['required', 'string'], 'programs.*.teaching_method' => ['required', 'string'],
            'programs.*.staff_notes' => ['required', 'array:assessments_and_decisions,next_step,references'], 'programs.*.staff_notes.*' => ['required', 'string'],
            'programs.*.sessions_count' => ['required', 'integer', 'between:1,500'], 'programs.*.minutes_per_session' => ['required', 'integer', 'between:1,480'], 'programs.*.weeks' => ['required', 'integer', 'between:1,104'],
            'programs.*.proposed' => ['required', 'boolean'], 'programs.*.entry_codes' => ['present', 'array'], 'programs.*.next_codes' => ['present', 'array'], 'programs.*.legacy_hashes' => ['present', 'array'],
        ])->validate();
        $source = str_replace("\r\n", "\n", file_get_contents(base_path('data/catalogue/catalogue.txt')));
        if (! hash_equals(hash('sha256', $source), $data['source_sha256'])) throw new \InvalidArgumentException('Catalogue source hash mismatch; regenerate the artifact.');
        $codes = array_column($data['programs'], 'code');
        $expected = [...array_map(fn ($n) => sprintf('AR%02d', $n), range(0, 10)), ...array_map(fn ($n) => sprintf('QR%02d', $n), range(1, 14)), ...array_map(fn ($n) => sprintf('QS%02d', $n), range(1, 5)), ...array_map(fn ($n) => sprintf('ST%02d', $n), range(1, 7)), ...array_map(fn ($n) => sprintf('HD%02d', $n), range(1, 8)), ...array_map(fn ($n) => sprintf('FQ%02d', $n), range(1, 7)), 'SN01', 'SR01', 'SR02', 'AQ01', 'AQ02', 'MQ01'];
        if (array_diff($expected, $codes) || array_diff($codes, $expected)) throw new \InvalidArgumentException('Catalogue code set mismatch.');
        foreach ($data['programs'] as $row) {
            $strings = [$row['title']['ar'], $row['summary'], $row['audience'], $row['reference_time'], $row['teaching_method'], ...array_values($row['staff_notes'])];
            foreach ($row['units'] as $unit) array_push($strings, $unit['title'], $unit['summary']);
            foreach ($strings as $value) if (! str_contains($source, $value)) throw new \InvalidArgumentException('Non-verbatim catalogue text: '.$row['code']);
            if (array_diff([...$row['entry_codes'], ...$row['next_codes']], $codes)) throw new \InvalidArgumentException('Unknown catalogue link.');
        }
    }

    private function transaction(array $data, bool $dryRun): array
    {
        DB::beginTransaction();
        try {
            SettingLock::lock();
            $report = ['dry_run' => $dryRun, 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'categories_created' => 0, 'categories_updated' => 0, 'preserved_fields' => [], 'state_conflicts' => [], 'approved_waitlist' => 0, 'total' => 58];
            $categories = $this->categories($report);
            foreach ($data['programs'] as $row) {
                $p = Program::where('code', $row['code'])->lockForUpdate()->first();
                $new = ! $p;
                $p ??= new Program(['code' => $row['code'], 'slug' => strtolower($row['code']), 'department_id' => $categories[$row['category_slug']]['department_id']]);
                $initialize = $new || $this->untouchedHandbookDraft($p, $row['legacy_hashes']);
                $values = ['category_id' => $categories[$row['category_slug']]['id'], 'summary.ar' => $row['summary'], 'content.audience.ar' => $row['audience'],
                    'content.reference_time.ar' => $row['reference_time'], 'content.teaching_method.ar' => $row['teaching_method'], 'content.proposed' => $row['proposed'],
                    'content.next_programs' => $row['next_codes'], 'staff_notes.catalogue' => $row['staff_notes'] + ['entry_codes' => $row['entry_codes']],
                    'sessions_count' => $row['sessions_count'], 'minutes_per_session' => $row['minutes_per_session'], 'weeks' => $row['weeks']];
                foreach ($row['title'] as $locale => $title) $values['title.'.$locale] = $title;
                $unmatched = [];
                foreach ($row['units'] as $i => $unit) {
                    $path = 'content.units.'.$i.'.title';
                    $current = $this->value($p, $path);
                    // A changed/reordered unit has no reliable positional match on first import.
                    if (! $new && $p->catalogue_baseline === null && $current !== null && $current !== $unit['title'] && (! isset($row['legacy_hashes'][$path]) || ! hash_equals($row['legacy_hashes'][$path], $this->hash($current)))) {
                        $report['preserved_fields'][] = $row['code'].':content.units.'.$i;
                        foreach ($unit as $key => $value) $unmatched['content.units.'.$i.'.'.$key] = $this->hash($value);
                        continue;
                    }
                    foreach ($unit as $key => $value) $values['content.units.'.$i.'.'.$key] = $value;
                }
                // Alternatives/recommendations in next-step text must never become AND enrolment gates.
                if ($new) $values['prerequisites'] = match ($row['code']) { 'AQ02' => ['AQ01'], 'SR02' => ['SR01'], 'MQ01' => ['FQ01', 'QS02'], default => [] };
                $baseline = $p->catalogue_baseline ?? [];
                $baseline = array_replace($baseline, $unmatched);
                foreach ($values as $path => $value) $this->merge($p, $path, $value, $baseline, $row['legacy_hashes'], $report, $row['code'], $new);
                $p->catalogue_baseline = $baseline;
                if ($new) $p->waitlist_only = true;
                if ($initialize) $p->waitlist_only = true;
                $dirty = $p->isDirty();
                if ($dirty) $p->save();
                if ($initialize) {
                    $p->refresh();
                    foreach ([ProgramState::InReview, ProgramState::Approved] as $state) $p->transitionTo($state);
                } elseif ($p->state !== ProgramState::Approved || ! $p->waitlist_only) {
                    $report['state_conflicts'][] = $p->code;
                }
                $new ? $report['created']++ : (($dirty || $initialize) ? $report['updated']++ : $report['unchanged']++);
                if ($p->state === ProgramState::Approved && $p->waitlist_only) $report['approved_waitlist']++;
            }
            $dryRun ? DB::rollBack() : DB::commit();
            return $report;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function untouchedHandbookDraft(Program $p, array $hashes): bool
    {
        if ($p->catalogue_baseline !== null || $p->builder_managed || $p->state !== ProgramState::Draft || ! $p->created_at->equalTo($p->updated_at) || ! isset($hashes['content'])) return false;
        foreach ($hashes as $path => $hash) if (! hash_equals($hash, $this->hash($this->value($p, $path)))) return false;
        return true;
    }

    private function categories(array &$report): array
    {
        $result = [];
        foreach (config('catalogue.categories') as $slug => $row) {
            $departmentSlug = $row['department'] ?? ($slug === 'quran' ? 'recitation' : $slug);
            $department = Department::firstOrNew(['slug' => $departmentSlug]);
            $bridge = ! isset($row['department']) && $slug !== 'quran';
            if (! $department->exists) {
                $legacy = collect(DepartmentSeeder::DEPARTMENTS)->first(fn ($v) => $v[0] === $departmentSlug);
                $ar = $legacy ? array_search($legacy, DepartmentSeeder::DEPARTMENTS, true) : null;
                $department->name = array_combine(['ar', 'en', 'fr'], [$ar ?: $row['names'][0], $legacy[1] ?? $row['names'][1], $legacy[2] ?? $row['names'][2]]);
                $department->sort = count($result); $department->save();
            }
            $c = ($bridge ? Category::where('department_id', $department->id)->first() : null) ?? Category::where('slug', $slug)->first() ?? new Category(['slug' => $slug]);
            $new = ! $c->exists;
            $baseline = $c->catalogue_baseline ?? [];
            $values = ['parent_id' => $row['parent'] ? $result[$row['parent']]['id'] : null, 'position' => count($result), 'show_on_home' => true, 'icon_key' => $row['icon'], 'colour' => $row['colour']];
            foreach (array_combine(['ar', 'en', 'fr'], $row['names']) as $locale => $name) $values['name.'.$locale] = $name;
            $legacyHashes = [];
            if ($bridge) {
                foreach ($department->getTranslations('name') as $locale => $name) $legacyHashes['name.'.$locale] = $this->hash($name);
                foreach (['parent_id' => null, 'position' => $department->sort, 'show_on_home' => false] as $path => $value) $legacyHashes[$path] = $this->hash($value);
                $c->department_id = $department->id;
            }
            foreach ($values as $path => $value) $this->merge($c, $path, $value, $baseline, $legacyHashes, $report, 'category:'.$slug, $new);
            $c->catalogue_baseline = $baseline;
            if ($c->isDirty()) { $c->save(); $new ? $report['categories_created']++ : $report['categories_updated']++; }
            $result[$slug] = ['id' => $c->id, 'department_id' => $department->id];
        }
        return $result;
    }

    private function merge(Model $m, string $path, mixed $desired, array &$baseline, array $legacy, array &$report, string $code, bool $new): void
    {
        $current = $this->value($m, $path);
        $hash = $this->hash($current);
        $owned = array_key_exists($path, $baseline) ? hash_equals($baseline[$path], $hash) : ($new || $current === null || $current === '' || (isset($legacy[$path]) && hash_equals($legacy[$path], $hash)));
        if ($owned) {
            [$root] = explode('.', $path);
            if ($root === $path) $m->$root = $desired;
            else {
                $value = in_array($root, $m->translatable ?? [], true) ? $m->getTranslations($root) : ($m->$root ?? []);
                Arr::set($value, substr($path, strlen($root) + 1), $desired); $m->$root = $value;
            }
        } elseif ($current !== $desired) $report['preserved_fields'][] = $code.':'.$path;
        // Baseline is the last source value, never an admin's custom value.
        $baseline[$path] = $this->hash($desired);
    }

    private function value(Model $m, string $path): mixed
    {
        [$root] = explode('.', $path);
        $value = in_array($root, $m->translatable ?? [], true) ? $m->getTranslations($root) : $m->$root;
        return $root === $path ? $value : Arr::get($value ?? [], substr($path, strlen($root) + 1));
    }

    private function hash(mixed $value): string
    {
        return hash('sha256', json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}
