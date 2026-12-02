<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Http\Requests\PublicCatalogRequest;
use App\Models\Certificate;
use App\Models\FormDefinition;
use App\Services\FormService;
use App\Support\PublicSite;
use Illuminate\Http\Request;

class PublicSiteController extends Controller
{
    public function page(Request $request, string $locale, string $page = 'home')
    {
        abort_unless(in_array($page, PublicSite::PAGES, true), 404);
        $data = $this->meta($page === 'home' ? '' : $page, __('public.'.$page));
        $data['page'] = $page;
        if ($page === 'home') {
            $data['programs'] = PublicSite::programs()->where('state', 'registration_open')->orderBy('code')->limit(4)->get();
            $data['homeSections'] = app(\App\Services\SiteEditor::class)->publicHome();
        }
        $data['contentPage'] = app(\App\Services\SiteEditor::class)->publicPage($page);
        if ($data['contentPage']) { $data['title'] = $data['contentPage']['title']; $data['description'] = mb_substr($data['contentPage']['body'], 0, 160); }
        if (in_array($page, ['contact', 'placement'])) {
            $form = FormDefinition::where('slug', $page)->where('status', 'published')->where('kind', $page)->first();
            $data['form'] = $form;
            $data['preview'] = false;
            $data['formLocked'] = $page === 'placement' && ! $request->user();
            if ($page === 'placement' && $request->user()?->isChild()) {
                abort(403);
            }
        }

        return response()->view('public.page', $data)->header('Cache-Control', 'private, no-store');
    }

    public function submitForm(Request $request, string $locale, FormDefinition $form, FormService $service)
    {
        return app(FormController::class)->submit($request, $form, $service);
    }

    public function programs(PublicCatalogRequest $request, string $locale)
    {
        $filters = $request->validated();
        $discovery = app(\App\Services\PublicDiscoveryData::class);
        if ($request->expectsJson()) return response()->json($discovery->catalogue($filters, 'programs'));
        $query = $discovery->sorted($discovery->programs($filters), $filters)->addSelect('cover_path')->with('category');
        $programs = $query->paginate(12)->withQueryString();
        $categories = $discovery->categoryTree();
        return view('public.programs', $this->meta('programs', __('public.programs')) + ['programs' => $programs, 'filters' => $filters, 'categories' => $discovery->activeCategories(), 'categoryTree' => $categories]);
    }

    public function program(Request $request, string $locale, string $slug)
    {
        $program = app(\App\Services\PublicDiscoveryData::class)->programs([])->addSelect('cover_path')->with('category')->where('slug', $slug)->firstOrFail();
        $course = app(\App\Services\PublicDiscoveryData::class)->course($program);
        if ($request->expectsJson()) return response()->json(['course' => $course]);
        $cohorts = $program->cohorts()->select(['id', 'program_id', 'name', 'capacity', 'weekdays', 'start_date', 'start_time', 'timezone', 'status'])
            ->whereIn('status', ['planned', 'started'])->withCount(['enrollments as seats_taken' => fn ($q) => $q->whereIn('status', EnrollmentStatus::seatHolding())])->orderBy('start_date')->get();
        $plans = $program->plans()->select(['id', 'program_id', 'name', 'price_cents', 'currency', 'sessions_per_month', 'group_size'])
            ->where('active', true)->whereNotNull('price_cents')->where('price_cents', '>=', 0)->where('currency', 'EUR')->get();
        $title = PublicSite::text($program, 'title');
        $schema = ['@context' => 'https://schema.org', '@type' => 'Course', 'name' => $title, 'description' => PublicSite::text($program, 'summary'), 'url' => PublicSite::url('programs/'.$slug), 'inLanguage' => $locale];

        $reviews = app(\App\Services\CourseCommunity::class)->publicReviews($program);
        $curriculum = app(\App\Services\PublicDiscoveryData::class)->curriculum($program);
        $courseFaqs = \App\Models\CourseQuestion::where('program_id', $program->id)->where('published', true)->orderBy('id')->limit(50)->get(['faq'])->map(fn ($q) => $q->faq[$locale] ?? null)->filter()->values();
        return view('public.program', $this->meta('programs/'.$slug, $title, PublicSite::text($program, 'summary')) + compact('program', 'course', 'cohorts', 'plans', 'schema', 'reviews', 'courseFaqs', 'curriculum'));
    }

    public function pricing(PublicCatalogRequest $request)
    {
        $request->validated();
        $programs = PublicSite::programs()->whereHas('plans', fn ($q) => $q->where('active', true)->whereNotNull('price_cents')->where('price_cents', '>=', 0)->where('currency', 'EUR'))
            ->with(['plans' => fn ($q) => $q->select(['id', 'program_id', 'name', 'price_cents', 'currency', 'sessions_per_month', 'group_size'])->where('active', true)->whereNotNull('price_cents')->where('price_cents', '>=', 0)->where('currency', 'EUR')])->orderBy('code')->paginate(12);

        return view('public.pricing', $this->meta('pricing', __('public.pricing')) + compact('programs'));
    }

    public function policy(Request $request, string $locale, string $policy)
    {
        abort_unless(in_array($policy, PublicSite::POLICIES, true), 404);
        // §16 is a drafting checklist, never legal terms. Production cannot serve it.
        $contentPage = app(\App\Services\SiteEditor::class)->publicPage($policy);
        // A must replace the legacy checklist view with the reviewed contentPage before HTML publication.
        abort_if(app()->environment('production'), 404);

        return view('public.policy', $this->meta('policies/'.$policy, $contentPage['title'] ?? __('public.policy_'.$policy)) + compact('policy', 'contentPage'));
    }

    public function verify(Request $request, string $locale, ?string $code = null)
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'regex:/^[A-Z0-9]{32}$/']]);
        $code ??= $data['code'] ?? null;
        abort_if($code !== null && ! preg_match('/^[A-Z0-9]{32}$/', $code), 404);
        $record = $code ? Certificate::where('code', $code)->first(['code', 'kind', 'issued_at', 'revoked_at']) : null;

        return response()->view('public.verify', $this->meta('verify'.($code ? '/'.$code : ''), __('public.verify')) + compact('record', 'code'))->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function meta(string $path, string $title, ?string $description = null): array
    {
        return ['bodyText' => fn ($key) => (! app()->environment('production') || config('public-site.copy_approved')) ? __('public.'.$key) : __('public.copy_pending'), 'publicPath' => $path, 'title' => $title, 'description' => $description ?? __('public.description'),
            'noindex' => ! config('public-site.copy_approved') || str_starts_with($path, 'policies/') || str_starts_with($path, 'verify') || in_array($path, ['contact', 'placement'])];
    }
}
