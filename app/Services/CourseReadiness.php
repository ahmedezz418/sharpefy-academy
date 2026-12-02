<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;

class CourseReadiness
{
    /** The same six criteria feed the index filter, task queue and checklist. */
    public function readyQuery(Builder $query): Builder
    {
        foreach (['ar', 'en', 'fr'] as $locale) {
            $query->whereNotNull('title->'.$locale)->where('title->'.$locale, '!=', '')
                ->where(fn ($q) => $q->where(fn ($s) => $s->whereNotNull('summary->'.$locale)->where('summary->'.$locale, '!=', ''))
                    ->orWhere(fn ($s) => $s->whereNotNull('description->'.$locale)->where('description->'.$locale, '!=', '')));
        }
        return $query->whereNotNull('cover_path')->where('cover_path', '!=', '')
            ->whereHas('lessons', fn ($q) => $q->where('status', 'published'))
            ->whereHas('category', fn ($q) => $q->where('active', true))
            ->whereNotNull('membership_tier')->whereBetween('membership_tier', [1, 3]);
    }
    public function filter(Builder $query, string $value): Builder
    {
        return $value === 'ready' ? $query->where(fn ($q) => $this->readyQuery($q))
            : $query->whereNot(fn ($q) => $this->readyQuery($q));
    }
    public function for(Program $program): array
    {
        $program->loadMissing('category');
        $translated = fn ($field, $locale) => (string) ($program->getTranslations($field)[$locale] ?? '') !== '';
        $titles = collect(['ar', 'en', 'fr'])->every(fn ($l) => $translated('title', $l));
        $descriptions = collect(['ar', 'en', 'fr'])->every(fn ($l) => $translated('summary', $l) || $translated('description', $l));
        $content = $program->builder_managed ? '/admin/programs/'.$program->id : '/teaching/content/'.$program->id;
        $checks = [
            ['key' => 'titles', 'done' => $titles, 'href' => '/admin/programs/'.$program->id.'#course-details'],
            ['key' => 'description', 'done' => $descriptions, 'href' => '/admin/programs/'.$program->id.'#course-details'],
            ['key' => 'cover', 'done' => filled($program->cover_path), 'href' => '/admin/programs/'.$program->id.'#course-content-tools'],
            ['key' => 'lessons', 'done' => (int) ($program->published_lessons_count ?? $program->lessons()->where('status', 'published')->count()) > 0, 'href' => $content],
            ['key' => 'category', 'done' => (bool) $program->category?->active, 'href' => '/admin/programs/'.$program->id.'#course-discovery'],
            ['key' => 'membership', 'done' => in_array((int) $program->membership_tier, [1, 2, 3], true), 'href' => '/admin/programs/'.$program->id.'#course-membership'],
        ];
        $done = count(array_filter($checks, fn ($c) => $c['done']));
        return ['completed' => $done, 'total' => count($checks), 'percent' => (int) round(100 * $done / count($checks)), 'checks' => $checks];
    }
}
