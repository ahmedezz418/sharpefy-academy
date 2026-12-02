<?php

namespace App\Services;

use App\Models\{HomeSection, ContentPage, User, Category, Program, InstructorProfile};
use App\Support\{PublicPageCache, PublicSite};
use Illuminate\Support\Facades\{DB, Gate, Validator};
use Illuminate\Validation\ValidationException;

class SiteEditor
{
    public const KINDS = ['hero', 'categories', 'featured_courses', 'latest_courses', 'category_sections', 'featured_instructors', 'testimonials', 'call_to_action'];
    public const PAGES = ['about', 'methodology', 'faq'];

    public function home(User $u, array $rows): void
    {
        Gate::forUser($u)->authorize('update', HomeSection::class);
        DB::transaction(function () use ($u, $rows) {
            // Whole-list replacement is serialized; a reader sees the old or new composition.
            SettingLock::lock();
            HomeSection::query()->delete();
            foreach ($rows as $i => $row) {
                $s = new HomeSection(['kind' => $row['kind'], 'content' => $row['content'], 'selection' => $row['selection'] ?? [], 'position' => $i, 'enabled' => $row['enabled']]);
                $s->approved_at = ! empty($row['copy_approved']) ? now() : null; $s->save();
            }
            activity('home')->causedBy($u)->event('home.saved')->log('home.saved'); PublicPageCache::invalidate();
        });
    }

    public function publicHome(): array
    {
        $discovery = app(PublicDiscoveryData::class);
        return $discovery->remember('home', fn () => $this->homeData($discovery));
    }

    private function homeData(PublicDiscoveryData $discovery): array
    {
        return HomeSection::where('enabled', true)->when(app()->environment('production'), fn ($q) => $q->whereNotNull('approved_at')->whereRaw(config('public-site.copy_approved') ? '1 = 1' : '1 = 0'))
            ->orderBy('position')->orderBy('id')->get()->map(function ($s) use ($discovery) {
                $data = ['kind' => $s->kind, 'position' => $s->position, 'text' => $s->content[app()->getLocale()] ?? [], 'items' => []];
                $ids = $s->selection ?? [];
                if (in_array($s->kind, ['categories', 'category_sections'], true)) {
                    $data['category_sections'] = $discovery->categorySections($ids);
                    $data['items'] = array_column($data['category_sections'], 'category');
                } elseif (in_array($s->kind, ['featured_courses', 'latest_courses'], true)) {
                    $query = $discovery->programs([])->addSelect('cover_path')->with('category');
                    if ($s->kind === 'latest_courses') $query->orderByDesc('created_at')->orderByDesc('id')->limit(12);
                    else {
                        // Bounded editor selection, ordered in PHP without vendor-specific FIELD().
                        $query->whereIn('id', $ids);
                    }
                    $rows = $query->get();
                    if ($s->kind === 'featured_courses') $rows = $rows->sortBy(fn ($p) => array_search($p->id, $ids, true));
                    $data['items'] = $rows->take(12)->map(fn ($p) => $discovery->card($p))->values()->all();
                } elseif ($s->kind === 'featured_instructors') {
                    $data['items'] = InstructorProfile::publiclyVisible()->whereIn('id', $ids)->orderBy('id')->limit(12)->get()->map(fn ($p) => $discovery->profile($p))->all();
                }
                return $data;
            })->all();
    }

    public function draft(User $u, string $slug, array $data): ContentPage
    {
        Gate::forUser($u)->authorize('update', ContentPage::class);
        abort_unless(in_array($slug, [...self::PAGES, ...PublicSite::POLICIES], true), 404);
        return DB::transaction(function () use ($u, $slug, $data) {
            SettingLock::lock();
            $page = ContentPage::create(['slug' => $slug, 'version' => ((int) ContentPage::where('slug', $slug)->max('version')) + 1, 'titles' => $data['titles'], 'bodies' => $data['bodies'], 'author_id' => $u->id]);
            activity('pages')->causedBy($u)->performedOn($page)->event('page.drafted')->log('page.drafted');
            return $page->fresh();
        });
    }

    public function publish(User $u, ContentPage $page, bool $ownerApproved): ContentPage
    {
        Gate::forUser($u)->authorize('publish', $page);
        return DB::transaction(function () use ($u, $page, $ownerApproved) {
            SettingLock::lock(); $page = ContentPage::whereKey($page->id)->lockForUpdate()->firstOrFail();
            if (in_array($page->slug, PublicSite::POLICIES, true) && (! $u->hasRole('super_admin') || ! $ownerApproved)) throw ValidationException::withMessages(['owner_approved' => __('completeness.owner_required')]);
            foreach (['ar', 'en', 'fr'] as $l) Validator::make(['title' => $page->titles[$l] ?? null, 'body' => $page->bodies[$l] ?? null], ['title' => ['required', 'string'], 'body' => ['required', 'string']])->validate();
            if (app()->environment('production') && ! in_array($page->slug, PublicSite::POLICIES, true) && ! config('public-site.copy_approved')) throw ValidationException::withMessages(['copy' => __('completeness.owner_required')]);
            foreach (ContentPage::where('slug', $page->slug)->where('status', 'published')->where('id', '!=', $page->id)->get() as $old) { $old->status = 'archived'; $old->save(); }
            $page->status = 'published'; $page->published_at ??= now(); $page->approved_by = $ownerApproved && $u->hasRole('super_admin') ? $u->id : null; $page->save();
            activity('pages')->causedBy($u)->performedOn($page)->event('page.published')->log('page.published'); PublicPageCache::invalidate(); return $page;
        });
    }

    public function publicPage(string $slug): ?array
    {
        $p = ContentPage::where('slug', $slug)->where('status', 'published')->latest('version')->first();
        if (! $p || (in_array($slug, PublicSite::POLICIES, true) && ! $p->approved_by) || (app()->environment('production') && ! in_array($slug, PublicSite::POLICIES, true) && ! config('public-site.copy_approved'))) return null;
        return ['slug' => $slug, 'version' => $p->version, 'title' => $p->titles[app()->getLocale()] ?? '', 'body' => $p->bodies[app()->getLocale()] ?? ''];
    }
}
