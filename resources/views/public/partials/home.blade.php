@php
    use App\Services\PublicDiscoveryData;
    use App\Support\PublicSite;
    $discovery = app(PublicDiscoveryData::class);
    $sections = collect($homeSections ?? [])->keyBy('kind');
    $categoryTree = $discovery->categoryTree();
    $homeFilter = fn ($card) => in_array($card['availability'], ['registration_open', 'coming_soon'], true);
    $featured = array_key_exists('featured_courses', $sections->all()) ? $sections['featured_courses']['items'] : $discovery->programs([])->addSelect('cover_path')->with('category')->take(12)->get()->map(fn ($p) => $discovery->card($p))->all();
    $latest = array_key_exists('latest_courses', $sections->all()) ? $sections['latest_courses']['items'] : $discovery->programs([])->addSelect('cover_path')->with('category')->orderByDesc('created_at')->orderByDesc('id')->take(12)->get()->map(fn ($p) => $discovery->card($p))->all();
    $courseGroups = $sections['category_sections']['category_sections'] ?? $sections['categories']['category_sections'] ?? $discovery->categorySections([]);
    $previewMarketing = ! app()->environment('production') || config('public-site.copy_approved');
@endphp

@if(isset($remaining))
    @php($locRibbon = app()->getLocale() === 'fr' ? 'fr' : 'en')
    <div class="sp-launch-ribbon">
        <div class="container sp-launch-ribbon__inner">
            <span class="sp-launch-ribbon__dot" aria-hidden="true"></span>
            <a href="{{ PublicSite::url('founders') }}">
                @if($remaining <= 0)
                    <span>{{ $locRibbon === 'fr' ? 'La Cohorte fondatrice est complète. Merci aux 100 fondateurs.' : 'The founding cohort is full. Thank you to our 100 founders.' }}</span>
                @elseif(isset($launch) && ! $launch->isOpen())
                    <strong>{{ $locRibbon === 'fr' ? 'Cohorte fondatrice : ouverture le 26 décembre' : 'Founding cohort: opening 26 December' }}</strong>
                    @if(isset($days))
                        <span aria-hidden="true">·</span>
                        <span>{{ __('academy.days', ['days' => $days]) }}</span>
                    @endif
                    <span aria-hidden="true">·</span>
                    <span>{{ __('academy.remaining', ['seats' => $remaining]) }}</span>
                    <span aria-hidden="true">→</span>
                @else
                    <strong>{{ $locRibbon === 'fr' ? 'Cohorte fondatrice :' : 'Founding cohort:' }}</strong>
                    <span>{{ $locRibbon === 'fr' ? "il reste {$remaining} places sur 100" : "{$remaining} of 100 seats left" }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ $locRibbon === 'fr' ? 'Devenir fondateur' : 'Become a founder' }} →</span>
                @endif
            </a>
        </div>
    </div>
@endif

@include('public.partials.door-of-light')

<section aria-label="{{ $bodyText('highlight_units') }}">
    <div class="container polish-highlights">
        @foreach(['units', 'teacher', 'progress'] as $highlight)
            <div class="sp-highlight-pill">
                <h2>{{ $bodyText('highlight_'.$highlight) }}</h2>
                <p>{{ $bodyText('highlight_'.$highlight.'_body') }}</p>
            </div>
        @endforeach
    </div>
</section>

<section id="impact" class="section polish-band">
    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">{{ $bodyText('home_about_eyebrow') }}</p>
            <h2>{{ __('academy.agency_title') }}</h2>
            <p class="lead">{{ __('academy.agency_body') }}</p>
        </div>
        <div class="polish-three">
            @foreach(['reading', 'family', 'beginning'] as $subject)
                <article class="af-card polish-topic">
                    <p class="af-kicker">{{ $bodyText('home_'.$subject.'_label') }}</p>
                    <h3>{{ $bodyText('home_'.$subject.'_title') }}</h3>
                    <p>{{ $bodyText('home_'.$subject.'_body') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="tracks" class="section af-discovery-section" data-af-slider aria-labelledby="tracks-title">
    <div class="container">
        <div class="polish-section-heading">
            <div>
                <h2 id="tracks-title">{{ $bodyText('categories_slider_title') }}</h2>
                <p>{{ $bodyText('categories_lead') }}</p>
            </div>
            <a class="af-button af-button--ghost sp-pill-btn" href="{{ PublicSite::url('hubs') }}">{{ __('public.all_categories') }}</a>
        </div>
        <div class="af-slider-frame">
            @include('public.partials.slider-controls')
            <div class="af-slider-track" data-af-slider-track tabindex="0" role="region" aria-label="{{ __('public.categories') }}">
            @forelse($categoryTree as $category)
                @php($category['url'] = PublicSite::url('hubs').'#'.$category['slug'])
                @include('public.partials.category-card', ['cardIndex' => $loop->iteration])
            @empty
                <p>{{ __('public.no_programs') }}</p>
            @endforelse
            </div>
        </div>
    </div>
</section>

@foreach(['featured-courses' => ['featured_courses_title', $featured], 'latest-courses' => ['latest_courses_title', $latest]] as $id => [$heading, $items])
    @php($filteredItems = array_values(array_filter($items, $homeFilter)))
    @if(count($filteredItems))
        <section id="{{ $id }}" class="section af-discovery-section {{ $loop->first ? 'polish-band' : '' }}" data-af-slider aria-labelledby="{{ $id }}-title">
            <div class="container">
                <div class="polish-section-heading">
                    <div><h2 id="{{ $id }}-title">{{ $bodyText($heading) }}</h2></div>
                    <a class="af-button af-button--ghost sp-pill-btn" href="{{ PublicSite::url('programs').($loop->last ? '?sort=newest' : '') }}">{{ __('public.all_courses') }}</a>
                </div>
                <div class="af-slider-frame">
                    @include('public.partials.slider-controls')
                    @include('public.cards', ['programs' => $filteredItems, 'slider' => true])
                </div>
            </div>
        </section>
    @endif
@endforeach

@foreach($courseGroups as $group)
    @php($items = array_values(array_filter($group['courses'], $homeFilter)))
    @if(count($items))
        <section id="cat-sec-{{ $group['category']['slug'] }}" class="section polish-band af-discovery-section" data-af-slider aria-labelledby="cat-title-{{ $group['category']['slug'] }}">
            <div class="container">
                <div class="polish-section-heading">
                    <div><h2 id="cat-title-{{ $group['category']['slug'] }}">{{ ($group['category']['name'][$locale] ?? null) ?: ($group['category']['name']['fr'] ?? $group['category']['name']['en'] ?? '') }}</h2></div>
                    <a class="af-button af-button--ghost sp-pill-btn" href="{{ $group['category']['url'] }}">{{ __('public.view_all_in_category') }}</a>
                </div>
                <div class="af-slider-frame">
                    @include('public.partials.slider-controls')
                    @include('public.cards', ['programs' => $items, 'slider' => true])
                </div>
            </div>
        </section>
    @endif
@endforeach

@if($previewMarketing)
    @includeIf('public.partials.creative-section')
@endif

<section id="why-us" class="section">
    <div class="container polish-method">
        <div class="polish-intro">
            <p class="af-kicker">{{ $bodyText('home_method_eyebrow') }}</p>
            <h2>{{ __('academy.method_title') }}</h2>
            <p class="lead">{{ __('academy.method_body') }}</p>
        </div>
        <div class="polish-two">
            @foreach(['transmission', 'units', 'assessment', 'circle'] as $method)
                <article class="polish-method__item">
                    <h3>{{ $bodyText('home_'.$method.'_title') }}</h3>
                    <p>{{ $bodyText('home_'.$method.'_body') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="journey" class="section polish-band">
    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">{{ $bodyText('home_journey_eyebrow') }}</p>
            <h2>{{ $bodyText('home_journey_title') }}</h2>
        </div>
        <ol class="polish-steps">
            @foreach(range(1, 4) as $step)
                <li>
                    <span class="polish-step-number" aria-hidden="true">{{ $step }}</span>
                    <h3>{{ $bodyText('home_step_'.$step.'_title') }}</h3>
                    <p>{{ $bodyText('home_step_'.$step.'_body') }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- AI Agents & Team (Équipe) Section — replaces fake "0 Instructors" & fake testimonials --}}
@include('public.partials.sharpefy-agents')

@include('public.partials.academy-launch-home')

@include('public.partials.membership-pricing')

<section id="faq" class="section polish-band" aria-labelledby="home-faq-title">
    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">{{ __('public.faq') }}</p>
            <h2 id="home-faq-title">{{ __('public.faq') }}</h2>
        </div>
        <div class="sp-faq-list">
            @foreach(__('academy.faq') as [$question, $answer])
                <details class="sp-faq-item" @if($loop->first) open @endif>
                    <summary>{{ $question }}</summary>
                    <p>{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section id="cta" class="section">
    <div class="container polish-closing">
        <h2 dir="ltr">{{ __('academy.brand_slogan') }}</h2>
        <p>{{ __('academy.brief_intro') }}</p>
        <div class="af-actions">
            <a class="af-button af-button--primary af-button--large sp-pill-btn" href="{{ PublicSite::url('mini-briefs') }}">{{ __('academy.cta') }}</a>
            <a class="af-button af-button--secondary af-button--large sp-pill-btn" href="{{ PublicSite::url('contact') }}">{{ __('public.contact') }}</a>
        </div>
    </div>
</section>
