<?php

namespace App\Http\Controllers;

use App\Models\{Category, InstructorProfile, Program, Lesson, LessonFile};
use App\Services\{PublicDiscoveryData, CourseCommunity};
use App\Support\PublicSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PublicCompletenessController extends Controller
{
    private function filters(Request $r): array {
        return $r->validate(['category_id' => ['nullable', 'integer', 'exists:categories,id'], 'language' => ['nullable', Rule::in(['ar','en','fr'])],
            'city' => ['nullable', 'string', 'max:80'], 'country' => ['nullable', 'regex:/^[A-Z]{2}$/'], 'page' => ['nullable', 'integer', 'between:1,10000'],
            'south' => ['nullable', 'numeric', 'between:-90,90', 'required_with:north,west,east'], 'north' => ['nullable', 'numeric', 'between:-90,90', 'gte:south', 'required_with:south,west,east'],
            'west' => ['nullable', 'numeric', 'between:-180,180', 'required_with:north,south,east'], 'east' => ['nullable', 'numeric', 'between:-180,180', 'gte:west', 'required_with:north,south,west']]);
    }
    private function meta(string $path, string $title): array { return ['title' => $title, 'description' => __('public.description'), 'publicPath' => $path, 'noindex' => ! config('public-site.copy_approved'), 'bodyText' => fn ($k) => (! app()->environment('production') || config('public-site.copy_approved')) ? __('public.'.$k) : __('public.copy_pending')]; }

    public function instructors(Request $r, string $locale, PublicDiscoveryData $s) {
        $f = $this->filters($r); $rows = $s->profiles($f)->paginate(12)->withQueryString();
        if ($r->expectsJson()) return response()->json($rows->through(fn ($p) => $s->profile($p)));
        return view('public.instructors', $this->meta('instructors', __('public.teachers')) + ['instructors' => $rows, 'filters' => $f, 'categories' => Category::where('active', true)->orderBy('position')->get()]);
    }
    public function map(Request $r, string $locale, PublicDiscoveryData $s) {
        $f = $this->filters($r);
        $rows = $s->profiles($f)->limit(501)->get(['id','slug','display_name','city','country','lat','lng']);
        return response()->json(['truncated' => $rows->count() > 500, 'pins' => $rows->take(500)->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->display_name, 'city' => $p->city, 'country' => $p->country, 'lat' => round($p->lat, 2), 'lng' => round($p->lng, 2)])->values()]);
    }
    public function instructor(Request $r, string $locale, string $slug, PublicDiscoveryData $s, CourseCommunity $c) {
        $p = InstructorProfile::publiclyVisible()->where('slug', $slug)->firstOrFail();
        $programs = PublicSite::programs()->whereIn('id', \App\Models\Cohort::where('teacher_id', $p->user_id)->select('program_id'))->orderBy('id')->paginate(12);
        $rating = $c->instructorRating($p->user_id);
        if ($r->expectsJson()) return response()->json(['instructor' => $s->profile($p), 'rating' => $rating, 'programs' => $programs->through(fn ($p) => $p->only(['id','slug','title','summary','state']))]);
        return view('public.instructor', $this->meta('instructors/'.$slug, $p->display_name) + ['profile' => $p, 'programs' => $programs, 'rating' => $rating]);
    }
    public function categories(\App\Http\Requests\PublicCatalogRequest $r, string $locale, PublicDiscoveryData $s) {
        $r->validated(); $categories = $s->categoryTree();
        if ($r->expectsJson()) return response()->json(compact('categories'));
        return view('public.categories', $this->meta('categories', __('public.categories')) + compact('categories'));
    }
    public function category(\App\Http\Requests\PublicCatalogRequest $r, string $locale, string $slug, PublicDiscoveryData $s) {
        $rows = $s->activeCategories();
        $cat = $rows->firstWhere('slug', $slug); abort_unless($cat, 404);
        $filters = array_replace($r->validated(), ['category_id' => $cat->id]);
        $subcategories = $rows->where('parent_id', $cat->id)->map(fn ($c) => $s->categoryCard($c))->values()->all();
        if ($r->expectsJson()) return response()->json(['category' => $s->categoryCard($cat), 'subcategories' => $subcategories] + $s->catalogue($filters, 'categories/'.$slug));
        $programs = $s->sorted($s->programs($filters), $filters)->addSelect('cover_path')->with('category')->paginate(12)->withQueryString();
        $categories = $s->categoryTree();
        return view('public.category', $this->meta('categories/'.$slug, $cat->getTranslation('name', $locale, false)) + ['category' => $cat, 'programs' => $programs, 'subcategories' => $subcategories, 'filters' => $filters, 'categories' => $categories]);
    }
    private function previewLesson(string $slug, Lesson $lesson): Program {
        $p = PublicSite::programs()->where('slug', $slug)->firstOrFail();
        abort_unless($lesson->program_id === $p->id && $lesson->status === 'published' && $lesson->free_preview && !\App\Models\LessonGate::where('lesson_id',$lesson->id)->exists() && in_array($lesson->kind, ['text','file','audio','video'], true), 404);
        return $p;
    }
    public function preview(string $locale, string $slug, Lesson $lesson) {
        $this->previewLesson($slug, $lesson);
        return response()->json(['title' => $lesson->getTranslation('title', $locale, false), 'kind' => $lesson->kind, 'body' => $lesson->body, 'video_url' => $lesson->video_url,
            'files' => $lesson->files()->get(['id', 'name', 'mime'])->map(fn ($f) => ['name' => $f->name, 'mime' => $f->mime, 'url' => PublicSite::url('programs/'.$slug.'/preview/'.$lesson->id.'/files/'.$f->id)])]);
    }
    public function previewFile(string $locale, string $slug, Lesson $lesson, LessonFile $file) {
        $this->previewLesson($slug, $lesson); abort_unless($file->lesson_id === $lesson->id, 404);
        return $this->file($file->path, $file->mime, ! str_starts_with($file->mime, 'audio/') && ! str_starts_with($file->mime, 'video/'));
    }
    public function cover(string $locale, string $slug) {
        $p = PublicSite::programs()->addSelect('cover_path')->where('slug', $slug)->firstOrFail(); return $this->file($p->cover_path);
    }
    public function categoryImage(string $locale, int $id) { $cat = Category::where('active', true)->findOrFail($id); return $this->file($cat->image_path, 'image/jpeg'); }
    public function studioImage(Request $r, Program $program, string $kind, ?int $index = null) {
        $this->authorize('view', $program); abort_unless(in_array($kind, ['share_image', 'gallery'], true), 404);
        $path = $kind === 'share_image' ? ($program->extras['share_image_path'] ?? null) : ($program->extras['gallery_paths'][$index] ?? null);
        return $this->file($path);
    }
    private function file(?string $path, ?string $mime = null, bool $attachment = false) {
        abort_unless($path && ! str_contains($path, '..') && ! str_contains($path, ':') && ! str_contains($path, '\\') && ! str_starts_with($path, '/') && Storage::disk('learning')->exists($path), 404);
        $full = Storage::disk('learning')->path($path);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Type' => $mime ?? (new \finfo(FILEINFO_MIME_TYPE))->file($full)];
        return $attachment ? response()->download($full, 'lesson.pdf', $headers) : response()->file($full, $headers);
    }
}
