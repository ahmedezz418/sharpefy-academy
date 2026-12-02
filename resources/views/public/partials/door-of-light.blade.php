@php
    $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';
    $heroCopy = [
        'en' => [
            'live_tag' => 'LIVE COHORT STUDIO',
            'card_title' => 'AI & Full-Stack Mastery',
            'card_sub' => 'UK-Accredited Career Track · 12 Weeks',
            'mastery' => 'Mastery',
            'cert_label' => 'Verified Credential',
            'cert_code' => 'SHP-UK-2026',
            'velocity_label' => 'Career Velocity',
            'velocity_val' => '+142%',
            'stat_1_val' => '10,000+',
            'stat_1_lbl' => 'Active Learners',
            'stat_2_val' => '4.9 / 5.0',
            'stat_2_lbl' => 'Student Rating',
            'stat_3_val' => '100%',
            'stat_3_lbl' => 'UK-Verified',
            'modules' => ['System Architecture & APIs', 'Applied AI Engineering', 'Capstone & Mentor Review'],
        ],
        'ar' => [
            'live_tag' => 'استوديو الدفعات المباشرة',
            'card_title' => 'إتقان الذكاء الاصطناعي والبرمجة',
            'card_sub' => 'مسار مهني معتمد في المملكة المتحدة · 12 أسبوعاً',
            'mastery' => 'الإتقان',
            'cert_label' => 'شهادة معتمدة',
            'cert_code' => 'SHP-UK-2026',
            'velocity_label' => 'سرعة النمو المهني',
            'velocity_val' => '+142%',
            'stat_1_val' => '+10,000',
            'stat_1_lbl' => 'متعلم نشط',
            'stat_2_val' => '4.9 / 5.0',
            'stat_2_lbl' => 'تقييم الطلاب',
            'stat_3_val' => '100%',
            'stat_3_lbl' => 'شهادات موثّقة',
            'modules' => ['هندسة الأنظمة والواجهات البرمجية', 'تطبيقات الذكاء الاصطناعي العملية', 'مشروع التخرج ومراجعة الخبير'],
        ],
        'fr' => [
            'live_tag' => 'STUDIO COHORTE EN DIRECT',
            'card_title' => 'Maîtrise IA & Full-Stack',
            'card_sub' => 'Parcours accrédité UK · 12 semaines',
            'mastery' => 'Maîtrise',
            'cert_label' => 'Certificat vérifié',
            'cert_code' => 'SHP-UK-2026',
            'velocity_label' => 'Progression carrière',
            'velocity_val' => '+142%',
            'stat_1_val' => '10 000+',
            'stat_1_lbl' => 'Apprenants actifs',
            'stat_2_val' => '4,9 / 5,0',
            'stat_2_lbl' => 'Satisfaction',
            'stat_3_val' => '100 %',
            'stat_3_lbl' => 'Accrédité UK',
            'modules' => ['Architecture Système & APIs', 'Ingénierie IA Appliquée', 'Projet Final & Mentorat'],
        ],
    ][$loc];
@endphp
<section class="sp-hero" aria-labelledby="door-title">
    <div class="sp-hero__grid-bg" aria-hidden="true"></div>
    <div class="container sp-hero__layout">
        <div class="sp-hero__copy">
            <div class="sp-hero__badge">
                <span class="sp-hero__pulse" aria-hidden="true"></span>
                <span>{{ $bodyText('door_kicker') }}</span>
            </div>
            <h1 id="door-title" class="sp-hero__title">{{ $bodyText('door_title') }}</h1>
            <p class="sp-hero__body">{{ $bodyText('door_body') }}</p>
            <div class="af-actions sp-hero__actions">
                <a class="af-button af-button--primary af-button--large sp-pill-btn" href="{{ \App\Support\PublicSite::url('programs') }}">
                    <span>{{ __('public.start_action') }}</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
                <a class="af-button af-button--secondary af-button--large sp-pill-btn" href="#why-us">{{ $bodyText('door_how') }}</a>
            </div>
            <dl class="sp-hero__stats">
                <div>
                    <dt>{{ $heroCopy['stat_1_lbl'] }}</dt>
                    <dd class="numeric">{{ $heroCopy['stat_1_val'] }}</dd>
                </div>
                <div>
                    <dt>{{ $heroCopy['stat_2_lbl'] }}</dt>
                    <dd class="numeric">{{ $heroCopy['stat_2_val'] }}</dd>
                </div>
                <div>
                    <dt>{{ $heroCopy['stat_3_lbl'] }}</dt>
                    <dd class="numeric">{{ $heroCopy['stat_3_val'] }}</dd>
                </div>
            </dl>
        </div>

        <div class="sp-hero__visual" aria-hidden="true">
            <div class="sp-hero__orb sp-hero__orb--violet"></div>
            <div class="sp-hero__orb sp-hero__orb--pink"></div>

            <!-- Main Glassmorphic Academy Studio Card -->
            <div class="sp-studio-card">
                <div class="sp-studio-card__top">
                    <span class="sp-live-pill"><i></i>{{ $heroCopy['live_tag'] }}</span>
                    <span class="sp-studio-card__code">UK · CPD</span>
                </div>

                <div class="sp-studio-card__head">
                    <div>
                        <div class="sp-studio-card__title">{{ $heroCopy['card_title'] }}</div>
                        <div class="sp-studio-card__sub">{{ $heroCopy['card_sub'] }}</div>
                    </div>
                    <div class="sp-ring" role="presentation">
                        <svg viewBox="0 0 80 80" width="68" height="68">
                            <defs>
                                <linearGradient id="sp-ring-g" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#6C63FF" />
                                    <stop offset="55%" stop-color="#FF6584" />
                                    <stop offset="100%" stop-color="#00F5D4" />
                                </linearGradient>
                            </defs>
                            <circle cx="40" cy="40" r="32" fill="none" stroke="rgba(255,255,255,0.10)" stroke-width="6" />
                            <circle cx="40" cy="40" r="32" fill="none" stroke="url(#sp-ring-g)" stroke-width="6" stroke-linecap="round" stroke-dasharray="201" stroke-dashoffset="16" transform="rotate(-90 40 40)" />
                        </svg>
                        <div class="sp-ring__val">94%<span>{{ $heroCopy['mastery'] }}</span></div>
                    </div>
                </div>

                <div class="sp-studio-card__modules">
                    @foreach($heroCopy['modules'] as $idx => $mod)
                        <div class="sp-mod-row">
                            <span class="sp-mod-row__dot {{ $idx < 2 ? 'is-done' : 'is-active' }}"></span>
                            <span class="sp-mod-row__name">{{ $mod }}</span>
                            <span class="sp-mod-row__bar"><i style="width: {{ [100, 88, 64][$idx] }}%"></i></span>
                        </div>
                    @endforeach
                </div>

                <div class="sp-studio-card__foot">
                    <div class="sp-avatars">
                        <span>SJ</span><span>MT</span><span>ER</span><span>+42</span>
                    </div>
                    <span class="sp-studio-card__verified">✦ Sharpefy Verified</span>
                </div>
            </div>

            <!-- Floating Credential Chip -->
            <div class="sp-float-chip sp-float-chip--top">
                <span class="sp-float-chip__icon sp-float-chip__icon--cyan">✓</span>
                <div>
                    <div class="sp-float-chip__title">{{ $heroCopy['cert_label'] }}</div>
                    <div class="sp-float-chip__meta">{{ $heroCopy['cert_code'] }}</div>
                </div>
            </div>

            <!-- Floating Velocity Chip -->
            <div class="sp-float-chip sp-float-chip--bottom">
                <span class="sp-float-chip__icon sp-float-chip__icon--pink">↗</span>
                <div>
                    <div class="sp-float-chip__title">{{ $heroCopy['velocity_label'] }}</div>
                    <div class="sp-float-chip__meta numeric">{{ $heroCopy['velocity_val'] }}</div>
                </div>
            </div>
        </div>
    </div>
</section>
