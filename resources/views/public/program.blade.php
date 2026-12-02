@extends('layouts.public')
@section('content')
@php
    use App\Models\Category;
    use App\Models\CourseUnit;
    use App\Models\InstructorProfile;
    use App\Models\Lesson;
    use App\Support\PublicSite;

    $locale = app()->getLocale();
    $rtl = $locale === 'ar';
    $cat = $program->category_id ? Category::find($program->category_id) : null;
    $catName = $cat ? ($cat->getTranslation('name', $locale, false) ?: $cat->getTranslation('name', 'ar', false)) : null;
    $catColour = $cat?->colour ?? '#d9a426';

    $cData = $course ?? [];
    $isProposed = !empty($cData['proposed']);
    $audienceStr = $cData['audience'] ?? '';
    if (empty($audienceStr) && $locale !== 'ar') $audienceStr = __('public.copy_pending');
    $referenceTime = $cData['reference_time'] ?? '';
    if (empty($referenceTime) && $locale !== 'ar') $referenceTime = __('public.copy_pending');
    $teachingMethod = $cData['teaching_method'] ?? '';
    if (empty($teachingMethod) && $locale !== 'ar') $teachingMethod = __('public.copy_pending');

    $catalogueUnits = $cData['units'] ?? [];
    $prereqs = $cData['prerequisites'] ?? [];
    $nextPrograms = $cData['next_programs'] ?? [];
    $instructorsList = $cData['instructors'] ?? [];
    $notifyUrl = $cData['notify_url'] ?? ('/programs/' . $program->id . '/waitlist');

    $availability = $cData['availability'] ?? ($program->waitlist_only ? 'coming_soon' : $program->state->value);

    $ratingCount = $reviews['count'] ?? 0;
    $ratingAverage = $reviews['average'] ?? null;
    $publishedReviews = $reviews['reviews'] ?? [];

    $allFaqs = collect($program->extras['faqs'][$locale] ?? $program->extras['faqs']['ar'] ?? []);
    if (!empty($courseFaqs) && count($courseFaqs)) {
        foreach ($courseFaqs as $cf) {
            if (!empty($cf['question'])) $allFaqs->push($cf);
        }
    }

    // Curriculum units & lessons (Studio CourseUnit + Lesson models, with fallback to legacy $program->content['units'])
    $dbUnits = CourseUnit::where('program_id', $program->id)->orderBy('position')->get();
    $dbLessons = Lesson::where('program_id', $program->id)->where('status', 'published')->orderBy('position')->get();
    $curriculumUnits = [];

    if ($dbUnits->isNotEmpty()) {
        foreach ($dbUnits as $u) {
            $uTitle = $u->titles[$locale] ?? $u->titles['ar'] ?? ('Unit ' . ($u->position + 1));
            $uLessons = $dbLessons->where('course_unit_id', $u->id)->map(fn ($l) => [
                'title' => $l->getTranslation('title', $locale, false) ?: $l->getTranslation('title', 'ar', false),
                'kind' => $l->kind,
                'duration' => $l->duration_minutes,
                'free_preview' => (bool) $l->free_preview,
                'body' => $l->free_preview ? $l->body : null,
            ])->values()->all();
            $curriculumUnits[] = ['title' => $uTitle, 'lessons' => $uLessons];
        }
    } elseif (!empty($program->content['units']) && is_array($program->content['units'])) {
        foreach ($program->content['units'] as $idx => $u) {
            $uTitle = $u['title'] ?? ('Unit ' . ($idx + 1));
            $uLessons = collect($u['lessons'] ?? [])->map(fn ($l, $lIdx) => [
                'title' => $l['title'] ?? ('Lesson ' . ($lIdx + 1)),
                'kind' => 'text',
                'duration' => $program->minutes_per_session ?? 25,
                'free_preview' => $idx === 0 && $lIdx === 0,
                'body' => ($idx === 0 && $lIdx === 0) ? ($l['content'] ?? '') : null,
            ])->all();
            $curriculumUnits[] = ['title' => $uTitle, 'lessons' => $uLessons];
        }
    }

    // Instructor profile from cohort teacher or first approved instructor
    $leadTeacherId = isset($cohorts) ? $cohorts->pluck('teacher_id')->filter()->first() : null;
    $instructorProfile = $leadTeacherId
        ? InstructorProfile::publiclyVisible()->where('user_id', $leadTeacherId)->first()
        : InstructorProfile::publiclyVisible()->first();

    $pageTitle = $title ?? PublicSite::text($program, 'title');
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-8 py-10 sm:py-14">

    <!-- Breadcrumb & Status Nav -->
    <nav class="flex items-center gap-2 text-xs text-gray-400 mb-8 flex-wrap" aria-label="Breadcrumb">
        <a href="/{{ $locale }}" class="hover:text-amber-400 transition-colors">{{ __('public.home') }}</a>
        <span>/</span>
        <a href="{{ PublicSite::url('programs') }}" class="hover:text-amber-400 transition-colors">{{ __('public.all_courses') }}</a>
        @if($cat)
            <span>/</span>
            <a href="{{ PublicSite::url('categories/' . $cat->slug) }}" class="hover:text-amber-400 transition-colors" style="color: {{ $catColour }}">
                {{ $catName }}
            </a>
        @endif
        <span>/</span>
        <span class="text-white font-medium">{{ $program->code }}</span>
    </nav>

    <!-- Course Hero Section (with Generated Cover & Info) -->
    <header class="ios-liquid-card p-6 sm:p-10 mb-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            
            <!-- Left: Hero Metadata & Titles -->
            <div class="lg:col-span-8 space-y-5">
                <div class="flex items-center gap-2.5 flex-wrap">
                    @if($cat)
                        <span class="px-3 py-1 rounded-full text-xs font-bold border"
                              style="background-color: {{ $catColour }}15; color: {{ $catColour }}; border-color: {{ $catColour }}30;">
                            {{ $catName }}
                        </span>
                    @endif
                    <span class="px-3 py-1 rounded-full text-xs font-mono font-bold bg-white/10 text-white border border-white/15">
                        {{ $program->code }}
                    </span>
                    @if($isProposed)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-purple-500/15 text-purple-300 border border-purple-500/30">
                            {{ __('public.proposed') }}
                        </span>
                    @endif
                    @if($availability === 'coming_soon')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                            {{ __('public.coming_soon') }}
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                            {{ __('state.' . $program->state->value) }}
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-4xl font-black text-white leading-tight">
                    {{ $pageTitle }}
                </h1>

                @if($ratingAverage)
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold">
                        <span>★ {{ number_format($ratingAverage, 1) }}</span>
                        <span class="text-gray-400 font-normal">({{ $ratingCount }} {{ $rtl ? 'تقييم' : ($locale === 'fr' ? 'avis' : 'reviews') }})</span>
                    </div>
                @endif

                <p class="text-sm sm:text-base text-gray-200 leading-relaxed font-light preserve-lines">
                    {{ PublicSite::text($program, 'summary') }}
                </p>

                <!-- Academic Specs Grid: Audience, Reference Time, Method -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-white/10">
                    <div class="space-y-1">
                        <span class="text-[11px] font-bold text-gray-400 block uppercase tracking-wider">{{ __('public.audience') }}</span>
                        <span class="text-xs sm:text-sm font-semibold text-white block">{{ $audienceStr ?: ($program->age_range ?: '—') }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="text-[11px] font-bold text-gray-400 block uppercase tracking-wider">{{ __('public.reference_time') }}</span>
                        <span class="text-xs sm:text-sm font-semibold text-white block">{{ $referenceTime ?: ($program->sessions_count . ' ' . __('public.sessions')) }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="text-[11px] font-bold text-gray-400 block uppercase tracking-wider">{{ __('public.teaching_method') }}</span>
                        <span class="text-xs sm:text-sm font-semibold text-white block">{{ $teachingMethod ?: ($rtl ? 'تلقي مباشر بالسند' : 'Live transmission') }}</span>
                    </div>
                </div>
            </div>

            <!-- Right: Generated Cover Display -->
            <div class="lg:col-span-4 flex justify-center lg:justify-end">
                <div class="w-full max-w-[280px] shadow-2xl rounded-2xl overflow-hidden border border-white/15">
                    @include('public.partials.course-cover', [
                        'program' => [
                            'code' => $program->code,
                            'title' => $pageTitle,
                            'cover_url' => $program->cover_path ? ('/en/programs/' . $program->slug . '/cover') : null,
                            'category_colour' => $catColour,
                            'category_icon' => $cat?->icon,
                            'category_name' => $catName,
                        ],
                        'aspect' => 'aspect-[4/3]',
                    ])
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content & Sidebar Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left 2 Cols: Description, Curriculum, Live Circles, Prerequisites, FAQs, Reviews -->
        <div class="lg:col-span-2 space-y-10">
            
            <!-- Description & Full Overview -->
            <section class="ios-liquid-card p-6 sm:p-8 space-y-4">
                <h2 class="text-lg sm:text-xl font-bold text-white mb-2">
                    {{ __('public.description') }}
                </h2>
                <div class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light preserve-lines">
                    {{ PublicSite::text($program, 'description') }}
                </div>
            </section>

            <!-- 4 Curriculum Units with Catalogue Summaries -->
            <section class="ios-liquid-card p-6 sm:p-8">
                <div class="flex items-center justify-between mb-6 flex-wrap gap-2">
                    <h2 class="text-lg sm:text-xl font-bold text-white">
                        {{ __('public.curriculum_outline') }}
                    </h2>
                    <span class="text-xs font-bold text-amber-400 bg-amber-400/10 px-3 py-1 rounded-full border border-amber-400/20">
                        {{ count($catalogueUnits) ?: count($curriculumUnits) }} {{ __('public.units_count') }}
                    </span>
                </div>

                <div class="space-y-4">
                    @if(!empty($catalogueUnits))
                        @foreach($catalogueUnits as $uIdx => $cu)
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10 hover:border-amber-400/30 transition-all">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center text-xs font-bold font-mono">
                                            {{ $uIdx + 1 }}
                                        </span>
                                        <h3 class="text-sm sm:text-base font-bold text-white">{{ $cu['title'] }}</h3>
                                    </div>
                                    <span class="text-xs text-gray-400 font-medium">
                                        {{ $cu['lessons_count'] ?? 10 }} {{ __('public.sessions') }}
                                    </span>
                                </div>
                                @php
                                    $uSummary = $cu['summary'] ?? '';
                                    if (empty($uSummary) && $locale !== 'ar') $uSummary = __('public.copy_pending');
                                @endphp
                                @if(!empty($uSummary))
                                    <p class="text-xs text-gray-300 leading-relaxed font-light ps-8">
                                        {{ $uSummary }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    @elseif(!empty($curriculumUnits))
                        @foreach($curriculumUnits as $uIdx => $cu)
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10">
                                <h3 class="text-sm sm:text-base font-bold text-white mb-2">{{ $cu['title'] }}</h3>
                                <p class="text-xs text-gray-400">{{ count($cu['lessons'] ?? []) }} {{ __('public.sessions') }}</p>
                            </div>
                        @endforeach
                    @else
                        <p class="text-xs text-gray-400">{{ __('public.copy_pending') }}</p>
                    @endif
                </div>
            </section>

            <!-- Live Circles Schedule (Always rendered when available) -->
            @if(isset($cohorts) && ($cohorts->isNotEmpty() || $availability !== 'coming_soon'))
                <section class="ios-liquid-card p-6 sm:p-8">
                    <h2 class="text-lg sm:text-xl font-bold text-white mb-6">
                        {{ __('public.schedule') }}
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @forelse($cohorts as $circle)
                            <article class="p-4 rounded-xl bg-white/5 border border-white/10 space-y-3">
                                <h3 class="font-bold text-white text-sm sm:text-base">{{ $circle->name }}</h3>
                                <dl class="grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <dt class="text-gray-400">{{ __('public.start') }}</dt>
                                        <dd class="text-gray-200 font-semibold">{{ $circle->start_date ? $circle->start_date->format('Y-m-d') : '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-400">{{ __('public.days') }}</dt>
                                        <dd class="text-gray-200 font-semibold">
                                            @if(is_array($circle->weekdays))
                                                @foreach($circle->weekdays as $day)
                                                    {{ __('weekday.'.$day) }}@if(! $loop->last)، @endif
                                                @endforeach
                                            @else
                                                -
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-400">{{ __('public.time') }}</dt>
                                        <dd class="text-gray-200 font-semibold"><bdi>{{ substr($circle->start_time ?? '', 0, 5) }} ({{ $circle->timezone ?? 'UTC' }})</bdi></dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-400">{{ __('public.seats') }}</dt>
                                        <dd class="text-amber-400 font-bold">{{ max(0, ($circle->capacity ?? 0) - ($circle->seats_taken ?? 0)) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @empty
                            <p class="text-xs text-gray-400 col-span-2">{{ __('public.no_circles') }}</p>
                        @endforelse
                    </div>
                </section>
            @endif

            <!-- Prerequisites & Next Programs -->
            @if(!empty($prereqs) || !empty($nextPrograms))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Prerequisites -->
                    @if(!empty($prereqs))
                        <div class="ios-liquid-card p-6">
                            <h3 class="text-sm font-bold text-amber-400 uppercase tracking-wider mb-3">
                                🔗 {{ __('public.prerequisites') }}
                            </h3>
                            <ul class="space-y-2">
                                @foreach($prereqs as $pre)
                                    @php
                                        $preTitle = is_array($pre['title'] ?? null) ? ($pre['title'][$locale] ?? $pre['title']['ar'] ?? '') : ($pre['title'] ?? '');
                                        if (empty($preTitle) && $locale !== 'ar') $preTitle = __('public.copy_pending');
                                    @endphp
                                    <li>
                                        <a href="{{ $pre['url'] ?? PublicSite::url('programs/'.$pre['code']) }}"
                                           class="text-xs text-gray-200 hover:text-amber-300 font-medium flex items-center gap-2 transition-colors">
                                            <span class="font-mono text-amber-400 bg-white/5 px-2 py-0.5 rounded border border-white/10 text-[11px]">{{ $pre['code'] }}</span>
                                            <span>{{ $preTitle }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Next Programs -->
                    @if(!empty($nextPrograms))
                        <div class="ios-liquid-card p-6">
                            <h3 class="text-sm font-bold text-amber-400 uppercase tracking-wider mb-3">
                                🚀 {{ __('public.next_programs') }}
                            </h3>
                            <ul class="space-y-2">
                                @foreach($nextPrograms as $nxt)
                                    @php
                                        $nxtTitle = is_array($nxt['title'] ?? null) ? ($nxt['title'][$locale] ?? $nxt['title']['ar'] ?? '') : ($nxt['title'] ?? '');
                                        if (empty($nxtTitle) && $locale !== 'ar') $nxtTitle = __('public.copy_pending');
                                    @endphp
                                    <li>
                                        <a href="{{ $nxt['url'] ?? PublicSite::url('programs/'.$nxt['code']) }}"
                                           class="text-xs text-gray-200 hover:text-amber-300 font-medium flex items-center gap-2 transition-colors">
                                            <span class="font-mono text-amber-400 bg-white/5 px-2 py-0.5 rounded border border-white/10 text-[11px]">{{ $nxt['code'] }}</span>
                                            <span>{{ $nxtTitle }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            <!-- FAQs -->
            @if($allFaqs->isNotEmpty())
                <section class="ios-liquid-card p-6 sm:p-8">
                    <h2 class="text-lg sm:text-xl font-bold text-white mb-6">
                        {{ __('public.faq') }}
                    </h2>
                    <div class="space-y-3">
                        @foreach($allFaqs as $fItem)
                            @if(!empty($fItem['question']))
                                <details class="bg-white/5 border border-white/10 rounded-xl p-4">
                                    <summary class="font-bold text-white text-xs sm:text-sm cursor-pointer list-none flex items-center justify-between">
                                        <span>{{ $fItem['question'] }}</span>
                                        <span class="text-amber-400 text-xs">▼</span>
                                    </summary>
                                    <p class="text-xs text-gray-300 leading-relaxed font-light mt-3 pt-3 border-t border-white/10">{{ $fItem['answer'] ?? '' }}</p>
                                </details>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- Reviews -->
            @if(!empty($publishedReviews))
                <section class="ios-liquid-card p-6 sm:p-8">
                    <h2 class="text-lg sm:text-xl font-bold text-white mb-6">
                        {{ $rtl ? 'تقييمات الطلاب' : 'Student Reviews' }}
                    </h2>
                    <div class="space-y-4">
                        @foreach($publishedReviews as $rev)
                            <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <strong class="text-xs text-white">{{ $rev['display_name'] ?? 'Student' }}</strong>
                                    <span class="text-amber-400 text-xs">★ {{ $rev['rating'] }}</span>
                                </div>
                                <p class="text-xs text-gray-300 leading-relaxed font-light">{{ $rev['body'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

        </div>

        <!-- Right 1 Col: Availability Card / Notify Me / Pricing / Faculty -->
        <aside class="space-y-8">
            
            <!-- Availability & Action Card -->
            <div class="ios-liquid-card p-6 sm:p-8 sticky top-24">
                @if($availability === 'coming_soon')
                    <div class="space-y-4">
                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                            {{ __('public.coming_soon') }}
                        </span>
                        <h3 class="text-lg sm:text-xl font-extrabold text-white">
                            {{ __('public.notify_me') }}
                        </h3>
                        <p class="text-xs text-gray-300 leading-relaxed font-light">
                            {{ __('public.notify_me_desc') }}
                        </p>

                        @if(session('waitlist_noted'))
                            <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs leading-relaxed">
                                {{ session('waitlist_noted') }}
                            </div>
                        @endif

                        @auth
                            <form method="POST" action="{{ $notifyUrl }}" class="space-y-3">
                                @csrf
                                @php $authUser = auth()->user(); @endphp
                                @if($authUser->isGuardian() && method_exists($authUser, 'children'))
                                    <label class="text-xs text-gray-300 block font-bold mb-1">{{ $rtl ? 'اختر الطالب' : 'Select Student' }}</label>
                                    <select name="student_id" required class="w-full bg-black/40 border border-white/20 rounded-xl p-2.5 text-xs text-white">
                                        @foreach($authUser->children as $child)
                                            <option value="{{ $child->id }}">{{ $child->name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" name="student_id" value="{{ $authUser->id }}">
                                @endif
                                <button type="submit" class="btn-amber w-full py-3.5 rounded-full text-xs sm:text-sm font-bold shadow-lg">
                                    {{ __('public.notify_me') }}
                                </button>
                            </form>
                        @endauth

                        @guest
                            <div class="space-y-3 pt-2">
                                <a href="/login?redirect={{ urlencode(url()->current()) }}" class="btn-amber w-full py-3.5 rounded-full text-xs sm:text-sm font-bold shadow-lg text-center block">
                                    {{ __('public.notify_me') }}
                                </a>
                                <p class="text-[11px] text-gray-400 text-center">
                                    {{ $rtl ? 'يتطلب تسجيل الاهتمام حساباً مجانياً لتصلك إشعارات فتح الدفعة.' : 'Sign in to register your interest for free notifications.' }}
                                </p>
                            </div>
                        @endguest
                    </div>
                @else
                    <!-- Registration Open State: Plans & Enroll -->
                    <h3 class="text-xl font-extrabold text-white mb-3">
                        {{ __('public.pricing') }}
                    </h3>
                    @include('public.plans')
                    <div class="mt-6 space-y-2">
                        <a href="/login?lang={{ $locale }}" class="btn-amber w-full py-3.5 rounded-full text-sm font-bold text-center block shadow-lg">
                            {{ __('public.enroll') }}
                        </a>
                    </div>
                @endif
            </div>

            <!-- Certified Faculty Card -->
            <div class="ios-liquid-card p-6">
                <h3 class="text-sm font-bold text-amber-400 uppercase tracking-wider mb-4">
                    {{ __('public.teachers') }}
                </h3>
                @forelse($instructorsList as $inst)
                    <div class="flex items-center gap-3 py-2 border-b border-white/5 last:border-0">
                        <div class="w-10 h-10 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40 flex items-center justify-center font-bold text-xs shrink-0">
                            {{ mb_substr($inst['name'] ?? 'م', 0, 1) }}
                        </div>
                        <div>
                            <p class="text-xs font-bold text-white">{{ $inst['name'] ?? '' }}</p>
                            @if(!empty($inst['specialty']))
                                <p class="text-[11px] text-gray-400">{{ $inst['specialty'] }}</p>
                            @endif
                        </div>
                    </div>
                @empty
                    @if($instructorProfile)
                        <div class="flex items-center gap-3 py-2">
                            <div class="w-10 h-10 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40 flex items-center justify-center font-bold text-xs shrink-0">
                                {{ mb_substr($instructorProfile->display_name ?? 'م', 0, 1) }}
                            </div>
                            <div>
                                <p class="text-xs font-bold text-white">{{ $instructorProfile->display_name }}</p>
                                <p class="text-[11px] text-gray-400">{{ $instructorProfile->getTranslation('headline', $locale, false) ?: $instructorProfile->getTranslation('headline', 'ar', false) }}</p>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-gray-300 font-light mb-3">
                            {{ __('public.teacher_pending') }}
                        </p>
                    @endif
                @endforelse
                <div class="pt-3 border-t border-white/10 mt-2">
                    <a href="{{ PublicSite::url('teachers') }}" class="text-xs font-bold text-amber-400 hover:text-amber-300 inline-flex items-center gap-1.5 transition-all">
                        <span>{{ __('public.all_instructors') }}</span>
                        <span aria-hidden="true">{{ $rtl ? '←' : '→' }}</span>
                    </a>
                </div>
            </div>

        </aside>
    </div>
</div>
@endsection
