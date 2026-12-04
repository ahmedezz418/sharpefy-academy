@php
    use App\Models\InstructorProfile;
    use App\Services\PublicDiscoveryData;
    use App\Support\PublicSite;
    $discovery = app(PublicDiscoveryData::class);
    $sections = collect($homeSections ?? [])->keyBy('kind');
    $categoryTree = $discovery->categoryTree();
    $homeFilter = fn ($card) => in_array($card['availability'], ['registration_open', 'coming_soon'], true);
    $featured = array_key_exists('featured_courses', $sections->all()) ? $sections['featured_courses']['items'] : $discovery->programs([])->addSelect('cover_path')->with('category')->take(12)->get()->map(fn ($p) => $discovery->card($p))->all();
    $latest = array_key_exists('latest_courses', $sections->all()) ? $sections['latest_courses']['items'] : $discovery->programs([])->addSelect('cover_path')->with('category')->orderByDesc('created_at')->orderByDesc('id')->take(12)->get()->map(fn ($p) => $discovery->card($p))->all();
    $courseGroups = $sections['category_sections']['category_sections'] ?? $sections['categories']['category_sections'] ?? $discovery->categorySections([]);
    $instructors = $sections['featured_instructors']['items'] ?? (InstructorProfile::query()->exists() ? InstructorProfile::publiclyVisible()->take(4)->get()->map(fn ($p) => $discovery->profile($p))->all() : []);
    $previewMarketing = ! app()->environment('production') || config('public-site.copy_approved');

    $testimonials = [
        'en' => [
            'eyebrow' => 'Student & Instructor Voices',
            'title' => 'Trusted by visionary learners worldwide',
            'items' => [
                ['name' => 'Sarah Jenkins', 'role' => 'AI Architect', 'initials' => 'SJ', 'quote' => 'Sharpefy’s live cohort structure and weekly architecture reviews helped me transition from backend engineering into leading AI systems in under four months.'],
                ['name' => 'Michael Tariq', 'role' => 'Full-Stack Lead', 'initials' => 'MT', 'quote' => 'Every module ends with a real production deliverable—not passive slides. The UK-verified certificate gave my portfolio instant credibility with global recruiters.'],
                ['name' => 'Dr. Emily Roberts', 'role' => 'Data Science Instructor', 'initials' => 'ER', 'quote' => 'As an instructor, Sharpefy handles cohort operations, grading workflows, and global marketing so I can focus completely on mentoring my students.'],
            ],
        ],
        'ar' => [
            'eyebrow' => 'آراء المتعلمين والمدربين',
            'title' => 'ثقة آلاف المتعلمين والخبراء حول العالم',
            'items' => [
                ['name' => 'سارة جينكينز', 'role' => 'مهندسة ذكاء اصطناعي', 'initials' => 'SJ', 'quote' => 'نظام الدفعات المباشرة والمراجعات الأسبوعية في شاربفاي ساعدني على الانتقال لقيادة أنظمة الذكاء الاصطناعي في أقل من أربعة أشهر.'],
                ['name' => 'مايكل طارق', 'role' => 'قائد تطوير Full-Stack', 'initials' => 'MT', 'quote' => 'كل وحدة تنتهي بمشروع عملي حقيقي وليس مجرد شرائح نظرية، والشهادة الموثقة منحت ملفي المهني مصداقية فورية.'],
                ['name' => 'د. إيميلي روبرتس', 'role' => 'مدربة علوم بيانات', 'initials' => 'ER', 'quote' => 'كمدربة، توفر لي شاربفاي إدارة الدفعات والتقييمات والدعم التسويقي العالمي لأركز بالكامل على توجيه طلابي.'],
            ],
        ],
        'fr' => [
            'eyebrow' => 'Témoignages',
            'title' => 'La confiance d’apprenants et de formateurs exigeants',
            'items' => [
                ['name' => 'Sarah Jenkins', 'role' => 'Architecte IA', 'initials' => 'SJ', 'quote' => 'Les cohortes en direct et les revues hebdomadaires de Sharpefy m’ont permis de passer à l’ingénierie IA en moins de quatre mois.'],
                ['name' => 'Michael Tariq', 'role' => 'Lead Full-Stack', 'initials' => 'MT', 'quote' => 'Chaque module aboutit à un livrable concret. Le certificat vérifié UK a immédiatement renforcé ma crédibilité auprès des recruteurs.'],
                ['name' => 'Dr Emily Roberts', 'role' => 'Formatrice Data Science', 'initials' => 'ER', 'quote' => 'Sharpefy gère les cohortes, les évaluations et la visibilité mondiale afin que je puisse me consacrer pleinement à mes étudiants.'],
            ],
        ],
    ][in_array($locale, ['ar', 'en', 'fr'], true) ? $locale : 'en'];
@endphp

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
            <h2>{{ $bodyText('home_about_title') }}</h2>
            <p class="lead">{{ $bodyText('home_about_body') }}</p>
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
            <a class="af-button af-button--ghost sp-pill-btn" href="{{ PublicSite::url('categories') }}">{{ __('public.all_categories') }}</a>
        </div>
        <div class="af-slider-frame">
            @include('public.partials.slider-controls')
            <div class="af-slider-track" data-af-slider-track tabindex="0" role="region" aria-label="{{ __('public.categories') }}">
            @forelse($categoryTree as $category)
                @include('public.partials.category-card', ['cardIndex' => $loop->iteration])
            @empty
                <p>{{ __('public.no_programs') }}</p>
            @endforelse
            </div>
        </div>
    </div>
</section>

@foreach(['featured-courses' => ['featured_courses_title', $featured], 'latest-courses' => ['latest_courses_title', $latest]] as $id => [$heading, $items])
    <section id="{{ $id }}" class="section af-discovery-section {{ $loop->first ? 'polish-band' : '' }}" data-af-slider aria-labelledby="{{ $id }}-title">
        <div class="container">
            <div class="polish-section-heading">
                <div><h2 id="{{ $id }}-title">{{ $bodyText($heading) }}</h2></div>
                <a class="af-button af-button--ghost sp-pill-btn" href="{{ PublicSite::url('programs').($loop->last ? '?sort=newest' : '') }}">{{ __('public.all_courses') }}</a>
            </div>
            <div class="af-slider-frame">
                @include('public.partials.slider-controls')
                @include('public.cards', ['programs' => array_values(array_filter($items, $homeFilter)), 'slider' => true])
            </div>
        </div>
    </section>
@endforeach

@foreach($courseGroups as $group)
    @php($items = array_values(array_filter($group['courses'], $homeFilter)))
    @if(count($items))
        <section id="cat-sec-{{ $group['category']['slug'] }}" class="section polish-band af-discovery-section" data-af-slider aria-labelledby="cat-title-{{ $group['category']['slug'] }}">
            <div class="container">
                <div class="polish-section-heading">
                    <div><h2 id="cat-title-{{ $group['category']['slug'] }}">{{ ($group['category']['name'][$locale] ?? null) ?: __('public.copy_pending') }}</h2></div>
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
            <h2>{{ $bodyText('home_method_title') }}</h2>
            <p class="lead">{{ $bodyText('home_method_body') }}</p>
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

<section id="instructors" class="section">
    <div class="container">
        <div class="polish-section-heading">
            <div>
                <h2>{{ $bodyText('instructors_title') }}</h2>
                <p>{{ $bodyText('instructors_lead') }}</p>
            </div>
            <a class="af-button af-button--secondary sp-pill-btn" href="{{ PublicSite::url('teachers') }}">{{ __('public.all_instructors') }}</a>
        </div>
        <div class="polish-instructors">
            @forelse($instructors as $instructor)
                <article class="af-card af-instructor-card">
                    @if($instructor['photo_url'])<img src="{{ $instructor['photo_url'] }}" alt="" width="72" height="72" loading="lazy">@else<span class="af-instructor-initial" aria-hidden="true">{{ mb_substr($instructor['display_name'], 0, 1) }}</span>@endif
                    <h3><a href="{{ $instructor['profile_url'] }}">{{ $instructor['display_name'] }}</a></h3>
                    @if($instructor['headline'])<p>{{ $instructor['headline'] }}</p>@endif
                    @if($instructor['bio'])<p class="preserve-lines">{{ $instructor['bio'] }}</p>@endif
                    @if($instructor['city'])<span class="af-chip">{{ $instructor['city'] }}</span>@endif
                </article>
            @empty
                <p>{{ __('public.teacher_pending') }}</p>
            @endforelse
        </div>
    </div>
</section>

@include('public.partials.sharpefy-agents')

@include('public.partials.membership-pricing')

<section id="testimonials" class="section polish-band" aria-labelledby="testimonials-title">
    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">{{ $testimonials['eyebrow'] }}</p>
            <h2 id="testimonials-title">{{ $testimonials['title'] }}</h2>
        </div>
        <div class="polish-three">
            @foreach($testimonials['items'] as $item)
                <article class="af-card sp-testimonial-card">
                    <div class="sp-testimonial-card__stars" aria-hidden="true">★★★★★</div>
                    <p class="sp-testimonial-card__quote">“{{ $item['quote'] }}”</p>
                    <div class="sp-testimonial-card__author">
                        <span class="sp-testimonial-card__avatar" aria-hidden="true">{{ $item['initials'] }}</span>
                        <div>
                            <strong>{{ $item['name'] }}</strong>
                            <span>{{ $item['role'] }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="faq" class="section" aria-labelledby="home-faq-title">
    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">{{ __('public.faq') }}</p>
            <h2 id="home-faq-title">{{ __('public.faq') }}</h2>
        </div>
        <div class="sp-faq-list">
            @foreach(range(0, 4) as $i)
                <details class="sp-faq-item" @if($i === 0) open @endif>
                    <summary>{{ $bodyText('faq_q'.$i) }}</summary>
                    <p>{{ $bodyText('faq_a'.$i) }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section id="cta" class="section">
    <div class="container polish-closing">
        <h2>{{ $bodyText('closing_title') }}</h2>
        <p>{{ $bodyText('home_closing_body') }}</p>
        <div class="af-actions">
            <a class="af-button af-button--primary af-button--large sp-pill-btn" href="{{ PublicSite::url('programs') }}">{{ __('public.start_action') }}</a>
            <a class="af-button af-button--secondary af-button--large sp-pill-btn" href="{{ PublicSite::url('contact') }}">{{ __('public.contact') }}</a>
        </div>
    </div>
</section>
