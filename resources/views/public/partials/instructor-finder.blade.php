@php
    use App\Models\Category;
    use App\Models\InstructorProfile;
    use App\Models\User;
    use App\Support\PublicSite;

    $locale = app()->getLocale();
    $citiesById = collect(config('cities', []))->keyBy('id');
    $activeCategories = isset($categories) && count($categories)
        ? collect($categories)
        : Category::where('active', true)->orderBy('position')->orderBy('id')->get();

    $rawProfiles = isset($instructors)
        ? (method_exists($instructors, 'getCollection') ? $instructors->getCollection() : collect($instructors))
        : InstructorProfile::publiclyVisible()->with('user')->orderBy('id')->get();

    $cards = $rawProfiles->map(function ($p) use ($locale, $citiesById, $activeCategories) {
        $cityObj = $citiesById->get($p->city);
        $cityLabel = $cityObj['names'][$locale] ?? $cityObj['names']['ar'] ?? $p->city ?? '';
        $catIds = is_array($p->specialties) ? $p->specialties : [];
        $catLabels = $activeCategories->whereIn('id', $catIds)->map(fn ($c) => $c->getTranslation('name', $locale, false) ?: $c->getTranslation('name', 'ar', false))->filter()->values()->all();
        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'name' => $p->display_name ?: ($p->user?->name ?? 'Instructor'),
            'headline' => $p->getTranslation('headline', $locale, false) ?: $p->getTranslation('headline', 'ar', false),
            'bio' => $p->getTranslation('bio', $locale, false) ?: $p->getTranslation('bio', 'ar', false),
            'qualifications' => $p->getTranslation('qualifications', $locale, false) ?: $p->getTranslation('qualifications', 'ar', false),
            'city' => $p->city,
            'country' => $p->country,
            'city_label' => trim($cityLabel . ($p->country ? ' · ' . $p->country : '')),
            'lat' => $p->lat ?? ($cityObj['lat'] ?? 30.04),
            'lng' => $p->lng ?? ($cityObj['lng'] ?? 31.24),
            'languages' => is_array($p->languages) ? $p->languages : ['ar'],
            'category_ids' => $catIds,
            'category_labels' => $catLabels,
            'experience_years' => $p->experience_years ?? 5,
            'photo_url' => $p->derivative_path ? "/{$locale}/instructor-photos/{$p->id}" : null,
            'profile_url' => PublicSite::url('programs'),
            'cta_label' => __('public.programs'),
        ];
    })->values();

    // Demo showcase fallback in local/testing when no profiles have been moderated yet
    if ($cards->isEmpty() && ! app()->environment('production')) {
        $fallbackCatId = $activeCategories->first()?->id ?? 1;
        $fallbackCatName = $activeCategories->first() ? ($activeCategories->first()->getTranslation('name', $locale, false) ?: $activeCategories->first()->getTranslation('name', 'ar', false)) : __('public.programs');
        $demoRows = [
            [
                'id' => 101,
                'slug' => 'sheikh-ahmed-al-misri',
                'names' => ['ar' => 'الشيخ أحمد المصري', 'en' => 'Sheikh Ahmed Al-Misri', 'fr' => 'Cheikh Ahmed Al-Misri'],
                'headlines' => ['ar' => 'مقرئ مجاز بالقراءات العشر وتصحيح التلاوة', 'en' => 'Certified Qari in Ten Recitations & Tajweed', 'fr' => 'Récitant certifié des dix lectures et du Tajweed'],
                'bios' => ['ar' => 'خبرة تزيد عن ١٢ عاماً في تحفيظ القرآن الكريم وتصحيح مخارج الحروف عبر الحلقات المباشرة.', 'en' => 'Over 12 years teaching Qur’an memorization and articulation points in live interactive circles.', 'fr' => 'Plus de 12 ans d’expérience dans l’enseignement du Coran et du Tajweed en direct.'],
                'city' => 'cairo',
                'country' => 'EG',
                'languages' => ['ar', 'en'],
                'experience_years' => 12,
            ],
            [
                'id' => 102,
                'slug' => 'ustadha-fatima-al-madani',
                'names' => ['ar' => 'الأستاذة فاطمة المدني', 'en' => 'Ustadha Fatima Al-Madani', 'fr' => 'Oustadha Fatima Al-Madani'],
                'headlines' => ['ar' => 'متخصصة في تأسيس العربية والقرآن للأطفال', 'en' => 'Specialist in Children’s Arabic & Qur’an Foundations', 'fr' => 'Spécialiste de l’arabe et du Coran pour enfants'],
                'bios' => ['ar' => 'منهج تربوي تفاعلي محبّب للأطفال والناشئة في المهجر مع متابعة دقيقة مع أولياء الأمور.', 'en' => 'Engaging, child-friendly pedagogy tailored for young learners and diaspora families.', 'fr' => 'Pédagogie interactive adaptée aux enfants et aux familles francophones.'],
                'city' => 'madinah',
                'country' => 'SA',
                'languages' => ['ar', 'en', 'fr'],
                'experience_years' => 9,
            ],
            [
                'id' => 103,
                'slug' => 'dr-youssef-al-fassi',
                'names' => ['ar' => 'د. يوسف الفاسي', 'en' => 'Dr. Youssef Al-Fassi', 'fr' => 'Dr Youssef Al-Fassi'],
                'headlines' => ['ar' => 'أستاذ البلاغة العربية والحديث الشريف', 'en' => 'Arabic Rhetoric, Grammar & Hadith Studies Instructor', 'fr' => 'Enseignant de langue arabe, rhétorique et Hadith'],
                'bios' => ['ar' => 'يركّز على بناء الملكة اللغوية وفهم نصوص الوحي بأسلوب ميسّر للناطقين بالعربية وغيرها.', 'en' => 'Focuses on classical Arabic fluency and foundational Hadith texts for adults and youth.', 'fr' => 'Spécialisé dans la maîtrise de l’arabe classique et l’étude des textes prophétiques.'],
                'city' => 'rabat',
                'country' => 'MA',
                'languages' => ['ar', 'fr', 'en'],
                'experience_years' => 14,
            ],
            [
                'id' => 104,
                'slug' => 'ustadh-bilal-al-faransi',
                'names' => ['ar' => 'الأستاذ بلال الفرنسي', 'en' => 'Ustadh Bilal Al-Faransi', 'fr' => 'Oustadh Bilal Al-Faransi'],
                'headlines' => ['ar' => 'معلم الفقه الميسّر والآداب الإسلامية للشباب', 'en' => 'Foundational Fiqh & Islamic Ethics Instructor', 'fr' => 'Enseignant de Fiqh pratique et d’éthique islamique'],
                'bios' => ['ar' => 'تقديم فقه العبادات اليومية والهوية الإسلامية للشباب في أوروبا بلغة واضحة قريبة.', 'en' => 'Clear, structured instruction in daily worship and Islamic character for European youth.', 'fr' => 'Enseignement clair et structuré du Fiqh quotidien pour les jeunes en Europe.'],
                'city' => 'paris',
                'country' => 'FR',
                'languages' => ['fr', 'ar', 'en'],
                'experience_years' => 7,
            ],
        ];
        $cards = collect($demoRows)->map(function ($d) use ($locale, $citiesById, $fallbackCatId, $fallbackCatName) {
            $cityObj = $citiesById->get($d['city']);
            $cityLabel = $cityObj['names'][$locale] ?? $cityObj['names']['ar'] ?? $d['city'];
            return [
                'id' => $d['id'],
                'slug' => $d['slug'],
                'name' => $d['names'][$locale] ?? $d['names']['ar'],
                'headline' => $d['headlines'][$locale] ?? $d['headlines']['ar'],
                'bio' => $d['bios'][$locale] ?? $d['bios']['ar'],
                'qualifications' => '',
                'city' => $d['city'],
                'country' => $d['country'],
                'city_label' => $cityLabel . ' · ' . $d['country'],
                'lat' => $cityObj['lat'] ?? 30.04,
                'lng' => $cityObj['lng'] ?? 31.24,
                'languages' => $d['languages'],
                'category_ids' => [$fallbackCatId],
                'category_labels' => [$fallbackCatName],
                'experience_years' => $d['experience_years'],
                'photo_url' => null,
                'profile_url' => PublicSite::url('programs'),
                'cta_label' => __('public.programs'),
            ];
        });
    }

    $availableCities = $cards->map(fn ($c) => ['id' => $c['city'], 'label' => $c['city_label']])->unique('id')->filter(fn ($c) => filled($c['id']))->values();
    $labels = [
        'ar' => [
            'search' => 'ابحث باسم المعلّم أو التخصص...',
            'all_categories' => 'جميع التخصصات',
            'all_languages' => 'جميع اللغات',
            'all_cities' => 'جميع المدن',
            'sort_name' => 'الترتيب: الأبجدي',
            'sort_exp' => 'الترتيب: الأكثر خبرة',
            'list_view' => 'عرض القائمة',
            'map_view' => 'عرض الخريطة',
            'focus_pin' => 'تحديد على الخريطة',
            'years_exp' => 'سنوات خبرة',
            'osm_note' => 'تُحمَّل مربعات الخريطة من OpenStreetMap عند فتح هذه الصفحة فقط، وتُعرض مواقع المعلمين على مستوى مركز المدينة حصراً لحماية الخصوصية.',
        ],
        'en' => [
            'search' => 'Search by instructor name or specialty...',
            'all_categories' => 'All Specialties',
            'all_languages' => 'All Languages',
            'all_cities' => 'All Cities',
            'sort_name' => 'Sort: Alphabetical',
            'sort_exp' => 'Sort: Most Experienced',
            'list_view' => 'List View',
            'map_view' => 'Map View',
            'focus_pin' => 'Show on Map',
            'years_exp' => 'yrs experience',
            'osm_note' => 'Map tiles load from OpenStreetMap on this page only. Instructor pins are rounded to city centres only for privacy.',
        ],
        'fr' => [
            'search' => 'Rechercher un enseignant ou une spécialité...',
            'all_categories' => 'Toutes les spécialités',
            'all_languages' => 'Toutes les langues',
            'all_cities' => 'Toutes les villes',
            'sort_name' => 'Tri : Alphabétique',
            'sort_exp' => 'Tri : Plus expérimentés',
            'list_view' => 'Vue liste',
            'map_view' => 'Vue carte',
            'focus_pin' => 'Voir sur la carte',
            'years_exp' => 'ans d’expérience',
            'osm_note' => 'Les tuiles de carte sont chargées depuis OpenStreetMap sur cette page uniquement ; les positions sont limitées au centre-ville.',
        ],
    ][$locale] ?? [];
@endphp

@push('styles')
    <link rel="stylesheet" href="/vendor/leaflet/leaflet.css">
@endpush

@push('scripts')
    <script id="af-instructor-finder-data" type="application/json">
        {!! json_encode(['locale' => $locale, 'instructors' => $cards], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
    <script src="/vendor/leaflet/leaflet.js" defer></script>
    <script src="/instructor-finder.js" defer></script>
@endpush

<section class="af-finder-section" aria-label="{{ __('public.teachers') }}">
    <!-- Filter Bar -->
    <div class="af-finder-filters">
        <div class="af-finder-filter-grid">
            <input
                id="af-filter-q"
                type="search"
                class="af-finder-input"
                placeholder="{{ $labels['search'] }}"
                aria-label="{{ __('public.search') }}"
            >
            <select id="af-filter-category" class="af-finder-select" aria-label="{{ $labels['all_categories'] }}">
                <option value="">{{ $labels['all_categories'] }}</option>
                @foreach($activeCategories as $cat)
                    <option value="{{ $cat->id }}">
                        {{ $cat->getTranslation('name', $locale, false) ?: $cat->getTranslation('name', 'ar', false) }}
                    </option>
                @endforeach
            </select>
            <select id="af-filter-language" class="af-finder-select" aria-label="{{ $labels['all_languages'] }}">
                <option value="">{{ $labels['all_languages'] }}</option>
                <option value="ar">العربية (AR)</option>
                <option value="en">English (EN)</option>
                <option value="fr">Français (FR)</option>
            </select>
            <select id="af-filter-city" class="af-finder-select" aria-label="{{ $labels['all_cities'] }}">
                <option value="">{{ $labels['all_cities'] }}</option>
                @foreach($availableCities as $cItem)
                    <option value="{{ $cItem['id'] }}">{{ $cItem['label'] }}</option>
                @endforeach
            </select>
            <select id="af-filter-sort" class="af-finder-select" aria-label="{{ $labels['sort_name'] }}">
                <option value="name">{{ $labels['sort_name'] }}</option>
                <option value="exp">{{ $labels['sort_exp'] }}</option>
            </select>
        </div>

        <!-- Mobile Map / List Switcher -->
        <div class="af-finder-mobile-bar">
            <span class="af-finder-count-pill">
                <strong id="af-finder-count">{{ $cards->count() }}</strong> {{ __('public.teachers') }}
            </span>
            <div class="af-finder-toggle-group" role="group">
                <button type="button" class="af-finder-toggle-btn is-active" data-view-toggle="list">
                    {{ $labels['list_view'] }}
                </button>
                <button type="button" class="af-finder-toggle-btn" data-view-toggle="map">
                    {{ $labels['map_view'] }}
                </button>
            </div>
        </div>
    </div>

    <!-- Split Layout: Synced List + Leaflet Map -->
    <div id="af-finder-layout" class="af-finder-layout" data-mobile-view="list">
        <div id="af-instructor-list" class="af-finder-list">
            @foreach($cards as $inst)
                <article
                    class="af-inst-card"
                    data-instructor-card="{{ $inst['id'] }}"
                    data-name="{{ $inst['name'] }} {{ $inst['headline'] }}"
                    data-categories="{{ implode(',', $inst['category_ids']) }}"
                    data-languages="{{ implode(',', $inst['languages']) }}"
                    data-city="{{ $inst['city'] }}"
                    data-exp="{{ $inst['experience_years'] }}"
                >
                    <div class="af-inst-card__top">
                        <div class="af-inst-avatar">
                            @if($inst['photo_url'])
                                <img src="{{ $inst['photo_url'] }}" alt="{{ $inst['name'] }}" loading="lazy">
                            @else
                                <span>{{ mb_substr($inst['name'], 0, 1) }}</span>
                            @endif
                        </div>
                        <div class="af-inst-card__meta">
                            <div class="af-inst-card__row">
                                <h2 class="af-inst-card__name">{{ $inst['name'] }}</h2>
                                @if($inst['city_label'])
                                    <span class="af-inst-city-badge">📍 {{ $inst['city_label'] }}</span>
                                @endif
                            </div>
                            <p class="af-inst-card__headline">{{ $inst['headline'] }}</p>
                        </div>
                    </div>

                    <p class="af-inst-card__bio">{{ $inst['bio'] }}</p>

                    <div class="af-inst-card__tags">
                        @foreach($inst['category_labels'] as $cLabel)
                            <span class="af-inst-tag af-inst-tag--gold">{{ $cLabel }}</span>
                        @endforeach
                        @foreach($inst['languages'] as $langCode)
                            <span class="af-inst-tag" dir="ltr">{{ strtoupper($langCode) }}</span>
                        @endforeach
                        @if($inst['experience_years'])
                            <span class="af-inst-tag">{{ $inst['experience_years'] }} {{ $labels['years_exp'] }}</span>
                        @endif
                    </div>

                    <div class="af-inst-card__actions">
                        <button
                            type="button"
                            class="button button-ghost af-inst-map-btn"
                            data-focus-instructor="{{ $inst['id'] }}"
                        >
                            📍 {{ $labels['focus_pin'] }}
                        </button>
                        <a class="button button-gold" href="{{ $inst['profile_url'] }}">
                            {{ __('public.programs') }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="af-finder-map-col">
            <div id="af-instructor-map" class="af-finder-map" role="region" aria-label="Instructor Map"></div>
            <p class="af-finder-osm-note">{{ $labels['osm_note'] }}</p>
        </div>
    </div>
</section>

