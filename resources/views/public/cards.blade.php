@php
    use App\Models\Category;
    use App\Support\PublicSite;
    $locale = app()->getLocale();
    $catsById = rescue(fn () => Category::all()->keyBy('id'), collect());
@endphp

<div class="{{ ($slider ?? false) ? 'af-slider-track' : 'af-program-grid' }}" @if($slider ?? false) data-af-slider-track tabindex="0" role="region" aria-label="{{ __('public.programs') }}" @else id="af-programs-grid" @endif>
@forelse($programs as $item)
@php
    $isArr = is_array($item);
    $slug = $isArr ? ($item['slug'] ?? '') : $item->slug;
    $code = $isArr ? ($item['code'] ?? '') : ($item->code ?? '');
    $rawState = $isArr ? ($item['state'] ?? 'registration_open') : ($item->state ?? 'registration_open');
    $stateVal = $rawState instanceof \BackedEnum ? $rawState->value : (is_scalar($rawState) ? (string) $rawState : 'registration_open');
    $waitlistOnly = $isArr ? ($item['waitlist_only'] ?? false) : ($item->waitlist_only ?? false);
    $availability = $isArr ? ($item['availability'] ?? null) : ($item->availability ?? null);
    if (!$availability) {
        $availability = ($stateVal === 'approved' && $waitlistOnly) ? 'coming_soon' : $stateVal;
    }

    $title = $isArr ? ($item['title'][$locale] ?? null) : $item->getTranslation('title', $locale, false);
    if (empty($title)) {
        $title = $locale === 'ar'
            ? ($isArr ? ($item['title']['ar'] ?? '') : $item->getTranslation('title', 'ar', false))
            : __('public.copy_pending');
    }

    $summary = $isArr ? ($item['summary'][$locale] ?? null) : $item->getTranslation('summary', $locale, false);
    if (empty($summary)) {
        $summary = $locale === 'ar'
            ? ($isArr ? ($item['summary']['ar'] ?? '') : $item->getTranslation('summary', 'ar', false))
            : __('public.copy_pending');
    }

    $catId = $isArr ? ($item['category_id'] ?? null) : $item->category_id;
    $cat = $isArr ? ($item['category'] ?? ($catId ? $catsById->get($catId) : null)) : ($catId ? $catsById->get($catId) : null);
    $catName = is_array($cat)
        ? ($cat['name'][$locale] ?? __('public.copy_pending'))
        : ($cat ? PublicSite::text($cat, 'name') : null);
    $catSlug = is_array($cat) ? ($cat['slug'] ?? '') : ($cat?->slug ?? '');
    $catColour = is_array($cat) ? ($cat['colour'] ?? '#d9a426') : ($cat?->colour ?? '#d9a426');

    $sessionsCount = $isArr ? ($item['sessions_count'] ?? null) : $item->sessions_count;
    $minutesPerSession = $isArr ? ($item['minutes_per_session'] ?? null) : $item->minutes_per_session;
    $ageRange = $isArr ? ($item['age_range'] ?? null) : $item->age_range;
    $level = $isArr ? ($item['level'] ?? null) : $item->level;
    $tags = $isArr ? ($item['tags'] ?? []) : ($item->tags ?? []);
@endphp
<article
    class="af-card af-course-card {{ ($slider ?? false) ? 'af-slider-card' : '' }} overflow-hidden flex flex-col justify-between group"
    data-program-card
    data-category="{{ $catSlug }}"
    data-level="{{ $level }}"
    data-age="{{ $ageRange }}"
    data-state="{{ $stateVal }}"
    data-availability="{{ $availability }}"
>
    <div>
        <!-- Top Cover (Generated or Real) -->
        <div class="af-course-card__cover relative overflow-hidden">
            @include('public.partials.course-cover', ['program' => $item, 'category' => $cat, 'aspect' => 'aspect-[16/10]'])

            <!-- Availability Badge Top Corner -->
            <div class="absolute top-3 {{ $locale === 'ar' ? 'left-3' : 'right-3' }} z-20">
                @if($availability === 'coming_soon')
                    <span class="af-status">

                        {{ __('public.coming_soon') }}
                    </span>
                @elseif($availability === 'registration_open')
                    <span class="af-status af-status--open">

                        {{ __('state.registration_open') }}
                    </span>
                @else
                    <span class="af-status">
                        {{ __('state.'.$stateVal) }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Body Details -->
        <div class="af-course-card__body p-5">
            <!-- Category and Code line -->
            <div class="af-course-card__eyebrow flex items-center justify-between gap-2 mb-2 text-xs">
                @if($catName)
                    <span class="font-bold uppercase tracking-wider text-amber-400/90 hover:text-amber-300 transition-colors">
                        {{ $catName }}
                    </span>
                @else
                    <span></span>
                @endif
                @if($code)
                    <span class="font-mono text-gray-400 bg-white/5 px-2 py-0.5 rounded border border-white/10 text-[11px]">
                        {{ $code }}
                    </span>
                @endif
            </div>

            <h3 class="af-course-card__title text-base font-extrabold text-white mb-2 leading-snug group-hover:text-amber-300 transition-colors ">
                <a href="{{ PublicSite::url('programs/'.$slug) }}" class="hover:underline">
                    {{ $title }}
                </a>
            </h3>

            @if($summary)
                <p class="af-course-card__summary text-xs text-gray-300 leading-relaxed mb-4 font-light">
                    {{ $summary }}
                </p>
            @endif

            <!-- Meta Attributes -->
            @if($sessionsCount || $ageRange || $level)
                <div class="af-course-card__meta flex flex-wrap items-center gap-2 pt-3 border-t border-white/10 text-[11px] text-gray-400">
                    @if($sessionsCount)
                        <span class="inline-flex items-center gap-1">
                            <span>{{ $sessionsCount }} {{ __('public.sessions') }}</span>
                            @if($minutesPerSession)
                                <span>({{ $minutesPerSession }} {{ __('public.minutes') }})</span>
                            @endif
                        </span>
                    @endif
                    @if($ageRange)
                        <span>• {{ $ageRange }}</span>
                    @endif
                    @if($level)
                        <span>• {{ $level }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Bottom Action Button -->
    <div class="af-course-card__action p-5 pt-0">
        @if($availability === 'coming_soon')
            <a href="{{ PublicSite::url('programs/'.$slug) }}" class="af-button af-button--secondary af-button--full">
                <span>{{ __('public.notify_me') }}</span><span aria-hidden="true" class="af-card-arrow">→</span>
            </a>
        @else
            <a href="{{ PublicSite::url('programs/'.$slug) }}" class="af-button af-button--secondary af-button--full">
                <span>{{ __('public.view_course') }}</span><span aria-hidden="true" class="af-card-arrow">→</span>
            </a>
        @endif
    </div>
</article>
@empty
<div class="col-span-full text-center py-12">
    <p class="text-sm text-gray-400">{{ __('public.no_programs') }}</p>
</div>
@endforelse
</div>
