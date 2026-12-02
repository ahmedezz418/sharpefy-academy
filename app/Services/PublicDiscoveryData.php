<?php

namespace App\Services;

use App\Models\{Category, InstructorProfile, Program, Lesson};
use App\Support\{PublicSite, PublicPageCache};
use Illuminate\Support\Facades\{DB, Cache};

class PublicDiscoveryData
{
    public function programs(array $f)
    {
        return PublicSite::programs()->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('title', 'like', '%'.$v.'%')->orWhere('code', 'like', '%'.$v.'%')))
            ->where(fn ($q) => $q->whereNull('category_id')->orWhereIn('category_id', $this->activeCategories()->pluck('id')))
            ->when($f['state'] ?? null, fn ($q, $v) => $q->where('state', $v))
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->whereIn('category_id', $this->descendantIds((int) $v)))
            ->when($f['level'] ?? null, fn ($q, $v) => $q->where('level', $v))
            ->when($f['age_range'] ?? null, fn ($q, $v) => $q->where('age_range', $v))
            ->when($f['language'] ?? null, fn ($q, $v) => $q->whereNotNull('title->'.$v)->where('title->'.$v, '!=', ''))
            ->when($f['price'] ?? null, fn ($q, $v) => $q->whereHas('plans', fn ($q) => $q->where('active', true)->where('currency', 'EUR')->whereNotNull('price_cents')->where('price_cents', $v === 'free' ? '=' : '>', 0)))
            ->when($f['availability'] ?? null, fn ($q, $v) => $v === 'coming_soon' ? $q->where('state', 'approved')->where('waitlist_only', true) : $q->where('state', $v));
    }

    public function sorted($query, array $filters)
    {
        return match ($filters['sort'] ?? 'code') {
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'title' => $query->orderBy('title->'.app()->getLocale())->orderBy('id'),
            default => $query->orderBy('code')->orderBy('id'),
        };
    }

    public function catalogue(array $filters, string $path): array
    {
        return $this->remember('catalogue:'.$path.':'.hash('sha256', json_encode($filters, JSON_THROW_ON_ERROR)), function () use ($filters, $path) {
            $programs = $this->sorted($this->programs($filters), $filters)->addSelect('cover_path')->with('category')
                ->paginate(12, ['*'], 'page', (int) ($filters['page'] ?? 1))->withPath(PublicSite::url($path))->appends($filters)->through(fn ($p) => $this->card($p));
            return ['programs' => $programs->toArray(), 'filters' => $filters, 'categories' => $this->categoryTree()];
        });
    }

    public function categoryCard(Category $c): array
    {
        return ['id' => $c->id, 'parent_id' => $c->parent_id, 'slug' => $c->slug, 'name' => $c->getTranslations('name'),
            'icon_key' => $c->icon_key, 'colour' => $c->colour, 'position' => $c->position, 'url' => PublicSite::url('categories/'.$c->slug)];
    }

    public function card(Program $p): array
    {
        $category = $p->relationLoaded('category') ? $p->category : null;
        return ['id' => $p->id, 'slug' => $p->slug, 'code' => $p->code, 'title' => $p->getTranslations('title'), 'summary' => $p->getTranslations('summary'),
            'state' => $p->state->value, 'waitlist_only' => (bool) $p->waitlist_only,
            'availability' => $p->state === \App\Enums\ProgramState::Approved && $p->waitlist_only ? 'coming_soon' : $p->state->value,
            'category_id' => $p->category_id, 'category' => $category?->active ? $this->categoryCard($category) : null, 'level' => $p->level, 'age_range' => $p->age_range,
            'sessions_count' => $p->sessions_count, 'minutes_per_session' => $p->minutes_per_session, 'weeks' => $p->weeks,
            'cover_url' => $p->cover_path ? PublicSite::url('programs/'.$p->slug.'/cover') : null, 'url' => PublicSite::url('programs/'.$p->slug)];
    }

    public function activeCategories()
    {
        $rows = Category::where('active', true)->orderBy('position')->orderBy('id')->get();
        // Filter descendants of hidden/orphan/cyclic ancestors as well as hidden nodes themselves.
        return $rows->filter(function ($c) use ($rows) {
            $seen = [$c->id]; $parent = $c->parent_id;
            while ($parent !== null) {
                if (in_array($parent, $seen, true) || ! ($ancestor = $rows->firstWhere('id', $parent))) return false;
                $seen[] = $parent; $parent = $ancestor->parent_id;
            }
            return true;
        });
    }

    public function descendantIds(int $id, $rows = null): array
    {
        $rows ??= $this->activeCategories();
        if (! $rows->contains('id', $id)) return [];
        $ids = [$id];
        do {
            $previous = count($ids);
            foreach ($rows as $row) if (in_array($row->parent_id, $ids, true) && ! in_array($row->id, $ids, true)) $ids[] = $row->id;
        } while (count($ids) > $previous);
        return $ids;
    }

    public function categorySnapshot()
    {
        $rows = $this->activeCategories();
        $rows->load(['programs' => fn ($q) => PublicSite::listed($q->select([...PublicSite::PROGRAM_COLUMNS, 'cover_path']))->orderBy('code')->orderBy('id')->limit(12)]);
        return $rows;
    }

    public function categorySections(array $ids = []): array
    {
        $rows = $this->categorySnapshot();
        return $rows->filter(fn ($c) => $c->show_on_home && (! $ids || in_array($c->id, $ids, true)))->map(fn ($c) => [
            'category' => $this->categoryCard($c), 'courses' => $rows->whereIn('id', $this->descendantIds($c->id, $rows))->flatMap(fn ($c) => $c->programs->map(function ($p) use ($c) { $p->setRelation('category', $c); return $p; }))
                ->sortBy('code')->take(12)->map(fn ($p) => $this->card($p))->values()->all(),
        ])->values()->all();
    }

    public function categoryTree(): array
    {
        return $this->remember('category-tree', function () {
            $rows = $this->categorySnapshot();
            $counts = PublicSite::programs()->reorder()->select('category_id')->selectRaw('COUNT(*) AS aggregate')->groupBy('category_id')->pluck('aggregate', 'category_id');
            $branch = function ($parent) use (&$branch, $rows, $counts) {
                return $rows->where('parent_id', $parent)->map(function ($c) use ($branch, $rows, $counts) {
                    $descendants = $rows->whereIn('id', $this->descendantIds($c->id, $rows));
                    return $this->categoryCard($c) + ['programs_count' => $descendants->sum(fn ($c) => (int) ($counts[$c->id] ?? 0)),
                        'courses' => $descendants->flatMap(fn ($c) => $c->programs->map(function ($p) use ($c) { $p->setRelation('category', $c); return $p; }))->sortBy('code')->take(4)->map(fn ($p) => $this->card($p))->values()->all(),
                        'children' => $branch($c->id)];
                })->values()->all();
            };
            return $branch(null);
        });
    }

    public function course(Program $p): array
    {
        return $this->remember('course:'.$p->id, function () use ($p) {
            $source = Program::whereKey($p->id)->first(['id', 'content', 'prerequisites']);
            $content = $source->content ?? [];
            $locale = app()->getLocale();
            $text = fn ($value) => is_array($value) && is_string($value[$locale] ?? null) ? $value[$locale] : '';
            $units = collect($content['units'] ?? [])->map(fn ($u) => ['title' => is_array($u['title'] ?? null) ? $text($u['title']) : ($locale === 'ar' && is_string($u['title'] ?? null) ? $u['title'] : ''),
                'summary' => is_array($u['summary'] ?? null) ? $text($u['summary']) : ($locale === 'ar' && is_string($u['summary'] ?? null) ? $u['summary'] : '')])->values()->all();
            $profiles = InstructorProfile::publiclyVisible()->whereIn('user_id', \App\Models\Cohort::where('program_id', $p->id)->whereIn('status', ['planned', 'started'])->select('teacher_id'))->orderBy('id')->limit(12)->get();
            $links = fn ($codes) => $this->programs([])->whereIn('code', is_array($codes) ? array_filter($codes, 'is_string') : [])->orderBy('code')->get()->map(fn ($p) => ['code' => $p->code, 'title' => $p->getTranslations('title'), 'url' => PublicSite::url('programs/'.$p->slug)])->all();
            return $this->card($p) + ['audience' => $text($content['audience'] ?? []), 'reference_time' => $text($content['reference_time'] ?? []), 'teaching_method' => $text($content['teaching_method'] ?? []),
                'units' => $units, 'proposed' => (bool) ($content['proposed'] ?? false), 'instructors' => $profiles->map(fn ($p) => $this->profile($p))->all(), 'notify_url' => '/programs/'.$p->id.'/waitlist',
                'next_programs' => $links($content['next_programs'] ?? []), 'prerequisites' => $links($source->prerequisites ?? [])];
        });
    }

    public function remember(string $key, callable $callback): array
    {
        $ttl = (int) config('public-site.cache_seconds');
        if ($ttl <= 0) return $callback();
        return Cache::remember(PublicPageCache::key('data:'.app()->getLocale().':'.$key), $ttl, $callback);
    }

    public function profiles(array $f)
    {
        $query = InstructorProfile::publiclyVisible()->when($f['category_id'] ?? null, fn ($q, $v) => $q->whereJsonContains('specialties', (int) $v))
            ->when($f['language'] ?? null, fn ($q, $v) => $q->whereJsonContains('languages', $v))
            ->when($f['city'] ?? null, fn ($q, $v) => $q->where('city', $v))->when($f['country'] ?? null, fn ($q, $v) => $q->where('country', $v));
        if (isset($f['south'])) $query->whereBetween('lat', [$f['south'], $f['north']])->whereBetween('lng', [$f['west'], $f['east']]);
        return $query->orderBy('id');
    }

    public function profile(InstructorProfile $p): array
    {
        return ['id' => $p->id, 'slug' => $p->slug, 'display_name' => $p->display_name, 'headline' => $p->getTranslation('headline', app()->getLocale(), false),
            'bio' => $p->getTranslation('bio', app()->getLocale(), false), 'qualifications' => $p->getTranslation('qualifications', app()->getLocale(), false),
            'specialties' => $p->specialties, 'languages' => $p->languages, 'experience_years' => $p->experience_years,
            'city' => $p->city, 'country' => $p->country, 'lat' => round($p->lat, 2), 'lng' => round($p->lng, 2),
            'photo_url' => $p->derivative_path ? PublicSite::url('instructor-photos/'.$p->id) : null, 'profile_url' => PublicSite::url('instructors/'.$p->slug)];
    }

    public function curriculum(Program $program): array
    {
        return Lesson::where('program_id', $program->id)->where('status', 'published')->with('courseUnit:id,titles,position')->orderBy('position')->orderBy('id')->get()
            ->map(fn ($l) => ['id' => $l->id, 'title' => $l->getTranslation('title', app()->getLocale(), false), 'unit' => $l->courseUnit?->titles[app()->getLocale()] ?? '',
                'unit_id' => $l->course_unit_id, 'kind' => $l->kind, 'duration_minutes' => $l->duration_minutes, 'free_preview' => (bool) $l->free_preview,
                'preview_url' => $l->free_preview && in_array($l->kind, ['text','file','audio','video'], true) ? PublicSite::url('programs/'.$program->slug.'/preview/'.$l->id) : null])->all();
    }
}
