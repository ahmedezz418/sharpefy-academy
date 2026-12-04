@php
    $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';
    $heroCopy = [
        'en' => [
            'live_tag' => 'LIVE COHORT STUDIO',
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
            'verified' => '✦ Sharpefy Verified',
            'tracks' => [
                [
                    'tab' => 'AI & Code',
                    'code' => 'DAI-GEN-I-F0001',
                    'title' => 'AI & Full-Stack Mastery',
                    'sub' => 'Insight · Skill · Career · Orion Agent IA',
                    'pct' => 94,
                    'snippet' => 'const agent = await sharpefy.deploy({ model: "v4" });',
                    'velocity' => '+142%',
                    'modules' => [
                        ['System Architecture & APIs', 100, true],
                        ['Applied AI Engineering', 88, true],
                        ['Capstone & Mentor Review', 68, false],
                    ],
                ],
                [
                    'tab' => 'Product & UX',
                    'code' => 'UX · PRO',
                    'title' => 'Design Systems & Product UX',
                    'sub' => 'Live Portfolio Cohort · 10 Weeks',
                    'pct' => 91,
                    'snippet' => 'tokens.sync({ theme: "midnight", contrast: "AAA" });',
                    'velocity' => '+128%',
                    'modules' => [
                        ['Design Tokens & Typography', 100, true],
                        ['Interactive Prototyping', 84, true],
                        ['Usability Lab & Critique', 72, false],
                    ],
                ],
                [
                    'tab' => 'Business & Growth',
                    'code' => 'MBA · EXEC',
                    'title' => 'Strategic Leadership & Growth',
                    'sub' => 'Executive Remote Cohort · 8 Weeks',
                    'pct' => 96,
                    'snippet' => 'metrics.forecast({ retention: "96%", scale: "Global" });',
                    'velocity' => '+165%',
                    'modules' => [
                        ['Go-To-Market & Positioning', 100, true],
                        ['Data-Driven Growth Loops', 92, true],
                        ['Boardroom Capstone Pitch', 78, false],
                    ],
                ],
            ],
        ],
        'ar' => [
            'live_tag' => 'استوديو الدفعات المباشرة',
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
            'stat_3_lbl' => 'اعتماد بريطاني',
            'verified' => '✦ معتمد من شاربفاي',
            'tracks' => [
                [
                    'tab' => 'البرمجة والذكاء',
                    'code' => 'UK · CPD',
                    'title' => 'إتقان الذكاء الاصطناعي والبرمجة',
                    'sub' => 'مسار مهني معتمد في المملكة المتحدة · 12 أسبوعاً',
                    'pct' => 94,
                    'snippet' => 'const agent = await sharpefy.deploy({ model: "v4" });',
                    'velocity' => '+142%',
                    'modules' => [
                        ['هندسة الأنظمة والواجهات البرمجية', 100, true],
                        ['تطبيقات الذكاء الاصطناعي العملية', 88, true],
                        ['مشروع التخرج ومراجعة الخبير', 68, false],
                    ],
                ],
                [
                    'tab' => 'تصميم المنتجات',
                    'code' => 'UX · PRO',
                    'title' => 'أنظمة التصميم وتجربة المستخدم',
                    'sub' => 'دفعة عملية لبناء معرض الأعمال · 10 أسابيع',
                    'pct' => 91,
                    'snippet' => 'tokens.sync({ theme: "midnight", contrast: "AAA" });',
                    'velocity' => '+128%',
                    'modules' => [
                        ['أنظمة الألوان والخطوط الحديثة', 100, true],
                        ['النماذج التفاعلية والحركة', 84, true],
                        ['اختبارات المستخدم والمراجعة المباشرة', 72, false],
                    ],
                ],
                [
                    'tab' => 'الأعمال والنمو',
                    'code' => 'MBA · EXEC',
                    'title' => 'القيادة الاستراتيجية ونمو الأعمال',
                    'sub' => 'دفعة تنفيذية عالمية عن بُعد · 8 أسابيع',
                    'pct' => 96,
                    'snippet' => 'metrics.forecast({ retention: "96%", scale: "Global" });',
                    'velocity' => '+165%',
                    'modules' => [
                        ['استراتيجيات دخول السوق والتموضع', 100, true],
                        ['تحليل البيانات ومضاعفة النمو', 92, true],
                        ['العرض التنفيذي لمشروع التخرج', 78, false],
                    ],
                ],
            ],
        ],
        'fr' => [
            'live_tag' => 'STUDIO COHORTE EN DIRECT',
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
            'verified' => '✦ Certifié Sharpefy',
            'tracks' => [
                [
                    'tab' => 'IA & Code',
                    'code' => 'UK · CPD',
                    'title' => 'Maîtrise IA & Full-Stack',
                    'sub' => 'Parcours accrédité UK · 12 semaines',
                    'pct' => 94,
                    'snippet' => 'const agent = await sharpefy.deploy({ model: "v4" });',
                    'velocity' => '+142%',
                    'modules' => [
                        ['Architecture Système & APIs', 100, true],
                        ['Ingénierie IA Appliquée', 88, true],
                        ['Projet Final & Mentorat', 68, false],
                    ],
                ],
                [
                    'tab' => 'Produit & UX',
                    'code' => 'UX · PRO',
                    'title' => 'Design Systems & Produit UX',
                    'sub' => 'Cohorte Portfolio en direct · 10 semaines',
                    'pct' => 91,
                    'snippet' => 'tokens.sync({ theme: "midnight", contrast: "AAA" });',
                    'velocity' => '+128%',
                    'modules' => [
                        ['Tokens & Typographie', 100, true],
                        ['Prototypage Interactif', 84, true],
                        ['Tests Utilisateurs & Revue', 72, false],
                    ],
                ],
                [
                    'tab' => 'Business & Growth',
                    'code' => 'MBA · EXEC',
                    'title' => 'Leadership & Croissance',
                    'sub' => 'Cohorte Exécutive · 8 semaines',
                    'pct' => 96,
                    'snippet' => 'metrics.forecast({ retention: "96%", scale: "Global" });',
                    'velocity' => '+165%',
                    'modules' => [
                        ['Stratégie Go-To-Market', 100, true],
                        ['Boucles de Croissance Data', 92, true],
                        ['Soutenance Projet Final', 78, false],
                    ],
                ],
            ],
        ],
    ][$loc];
    $firstTrack = $heroCopy['tracks'][0];
@endphp
<section class="sp-hero" data-sp-hero aria-labelledby="door-title">
    <div class="sp-hero__grid-bg" aria-hidden="true"></div>
    <div class="sp-hero__particles" aria-hidden="true">
        <i style="--px:12%;--py:22%;--pd:0s;--pt:7s"></i>
        <i style="--px:28%;--py:78%;--pd:1.4s;--pt:9s"></i>
        <i style="--px:48%;--py:18%;--pd:2.2s;--pt:8s"></i>
        <i style="--px:74%;--py:28%;--pd:0.8s;--pt:10s"></i>
        <i style="--px:86%;--py:72%;--pd:3s;--pt:8.5s"></i>
        <i style="--px:62%;--py:84%;--pd:1.8s;--pt:11s"></i>
    </div>

    <div class="container sp-hero__layout">
        <div class="sp-hero__copy">
            <div class="sp-hero__badge sp-anim-in" style="--delay: 0ms">
                <span class="sp-hero__pulse" aria-hidden="true"></span>
                <span>{{ $bodyText('door_kicker') }}</span>
            </div>
            <h1 id="door-title" class="sp-hero__title sp-anim-in" style="--delay: 80ms">{{ $bodyText('door_title') }}</h1>
            <p class="sp-hero__body sp-anim-in" style="--delay: 160ms">{{ $bodyText('door_body') }}</p>
            <div class="af-actions sp-hero__actions sp-anim-in" style="--delay: 240ms">
                <a class="af-button af-button--primary af-button--large sp-pill-btn sp-cta-shine" href="{{ \App\Support\PublicSite::url('programs') }}">
                    <span>{{ __('public.start_action') }}</span>
                    <svg class="sp-arrow-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
                <a class="af-button af-button--secondary af-button--large sp-pill-btn" href="#why-us">{{ $bodyText('door_how') }}</a>
            </div>
            <dl class="sp-hero__stats sp-anim-in" style="--delay: 320ms">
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

        <div class="sp-hero__visual sp-anim-in" style="--delay: 180ms" data-sp-tilt-wrap>
            <div class="sp-hero__orb sp-hero__orb--violet" aria-hidden="true"></div>
            <div class="sp-hero__orb sp-hero__orb--pink" aria-hidden="true"></div>

            <!-- Interactive Floating Credential Chip (Desktop) -->
            <div class="sp-float-chip sp-float-chip--top" aria-hidden="true">
                <span class="sp-float-chip__icon sp-float-chip__icon--cyan">✓</span>
                <div>
                    <div class="sp-float-chip__title">{{ $heroCopy['cert_label'] }}</div>
                    <div class="sp-float-chip__meta">{{ $heroCopy['cert_code'] }}</div>
                </div>
            </div>

            <!-- Main Interactive Glassmorphic Academy Studio Card -->
            <div class="sp-studio-card" data-sp-studio>
                <div class="sp-studio-card__spotlight" aria-hidden="true"></div>

                <!-- Interactive Track Switcher Tabs -->
                <div class="sp-track-tabs" role="tablist" aria-label="{{ $heroCopy['live_tag'] }}">
                    @foreach($heroCopy['tracks'] as $tIdx => $tr)
                        <button
                            type="button"
                            role="tab"
                            class="sp-track-tab {{ $tIdx === 0 ? 'is-active' : '' }}"
                            aria-selected="{{ $tIdx === 0 ? 'true' : 'false' }}"
                            data-sp-track-btn="{{ $tIdx }}"
                        >{{ $tr['tab'] }}</button>
                    @endforeach
                </div>

                <div class="sp-studio-card__top">
                    <span class="sp-live-pill"><i></i>{{ $heroCopy['live_tag'] }}</span>
                    <span class="sp-studio-card__code" data-sp-code>{{ $firstTrack['code'] }}</span>
                </div>

                <div class="sp-studio-card__head">
                    <div>
                        <div class="sp-studio-card__title" data-sp-title>{{ $firstTrack['title'] }}</div>
                        <div class="sp-studio-card__sub" data-sp-sub>{{ $firstTrack['sub'] }}</div>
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
                            <circle class="sp-ring__arc" data-sp-arc cx="40" cy="40" r="32" fill="none" stroke="url(#sp-ring-g)" stroke-width="6" stroke-linecap="round" stroke-dasharray="201" stroke-dashoffset="12" transform="rotate(-90 40 40)" />
                        </svg>
                        <div class="sp-ring__val"><b data-sp-pct>{{ $firstTrack['pct'] }}%</b><span>{{ $heroCopy['mastery'] }}</span></div>
                    </div>
                </div>

                <!-- Live Code / Skill Console Preview -->
                <div class="sp-code-bar" dir="ltr">
                    <span class="sp-code-bar__dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    <code data-sp-snippet>{{ $firstTrack['snippet'] }}</code>
                    <span class="sp-code-bar__cursor" aria-hidden="true"></span>
                </div>

                <div class="sp-studio-card__modules" data-sp-modules>
                    @foreach($firstTrack['modules'] as $mod)
                        <div class="sp-mod-row">
                            <span class="sp-mod-row__dot {{ $mod[2] ? 'is-done' : 'is-active' }}"></span>
                            <span class="sp-mod-row__name">{{ $mod[0] }}</span>
                            <span class="sp-mod-row__bar"><i style="width: {{ $mod[1] }}%"></i></span>
                        </div>
                    @endforeach
                </div>

                <div class="sp-studio-card__foot">
                    <div class="sp-avatars">
                        <span>SJ</span><span>MT</span><span>ER</span><span>+42</span>
                    </div>
                    <span class="sp-studio-card__verified">{{ $heroCopy['verified'] }}</span>
                </div>
            </div>

            <!-- Floating Velocity Chip (Desktop) -->
            <div class="sp-float-chip sp-float-chip--bottom" aria-hidden="true">
                <span class="sp-float-chip__icon sp-float-chip__icon--pink">↗</span>
                <div>
                    <div class="sp-float-chip__title">{{ $heroCopy['velocity_label'] }}</div>
                    <div class="sp-float-chip__meta numeric" data-sp-velocity>{{ $firstTrack['velocity'] }}</div>
                </div>
            </div>

            <!-- Mobile-Only Clean Inline Badges Row -->
            <div class="sp-mobile-chips" aria-hidden="true">
                <div class="sp-mobile-chip">
                    <span class="sp-float-chip__icon sp-float-chip__icon--cyan">✓</span>
                    <div>
                        <div class="sp-float-chip__title">{{ $heroCopy['cert_label'] }}</div>
                        <div class="sp-float-chip__meta">{{ $heroCopy['cert_code'] }}</div>
                    </div>
                </div>
                <div class="sp-mobile-chip">
                    <span class="sp-float-chip__icon sp-float-chip__icon--pink">↗</span>
                    <div>
                        <div class="sp-float-chip__title">{{ $heroCopy['velocity_label'] }}</div>
                        <div class="sp-float-chip__meta numeric" data-sp-velocity-m>{{ $firstTrack['velocity'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var root = document.currentScript.closest('[data-sp-hero]');
        if (!root) return;
        var tracks = @json($heroCopy['tracks']);
        var btns = root.querySelectorAll('[data-sp-track-btn]');
        var titleEl = root.querySelector('[data-sp-title]');
        var subEl = root.querySelector('[data-sp-sub]');
        var codeEl = root.querySelector('[data-sp-code]');
        var pctEl = root.querySelector('[data-sp-pct]');
        var arcEl = root.querySelector('[data-sp-arc]');
        var snipEl = root.querySelector('[data-sp-snippet]');
        var modWrap = root.querySelector('[data-sp-modules]');
        var velEl = root.querySelector('[data-sp-velocity]');
        var velMEl = root.querySelector('[data-sp-velocity-m]');
        var studio = root.querySelector('[data-sp-studio]');
        var active = 0;
        var timer = null;

        function renderTrack(idx) {
            var t = tracks[idx];
            if (!t) return;
            active = idx;
            btns.forEach(function (b, i) {
                b.classList.toggle('is-active', i === idx);
                b.setAttribute('aria-selected', i === idx ? 'true' : 'false');
            });
            if (studio) {
                studio.classList.remove('is-switching');
                void studio.offsetWidth;
                studio.classList.add('is-switching');
            }
            if (titleEl) titleEl.textContent = t.title;
            if (subEl) subEl.textContent = t.sub;
            if (codeEl) codeEl.textContent = t.code;
            if (pctEl) pctEl.textContent = t.pct + '%';
            if (arcEl) arcEl.style.strokeDashoffset = (201 - (201 * t.pct / 100)).toFixed(1);
            if (snipEl) snipEl.textContent = t.snippet;
            if (velEl) velEl.textContent = t.velocity;
            if (velMEl) velMEl.textContent = t.velocity;
            if (modWrap) {
                modWrap.innerHTML = t.modules.map(function (m) {
                    return '<div class="sp-mod-row">' +
                        '<span class="sp-mod-row__dot ' + (m[2] ? 'is-done' : 'is-active') + '"></span>' +
                        '<span class="sp-mod-row__name">' + m[0].replace(/</g, '&lt;') + '</span>' +
                        '<span class="sp-mod-row__bar"><i style="width:' + m[1] + '%"></i></span>' +
                    '</div>';
                }).join('');
            }
        }

        btns.forEach(function (btn, idx) {
            btn.addEventListener('click', function () {
                renderTrack(idx);
                if (timer) { clearInterval(timer); timer = null; }
            });
        });

        var reduced = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduced) {
            timer = setInterval(function () { renderTrack((active + 1) % tracks.length); }, 5500);
        }

        // Smooth 3D tilt + cursor spotlight on fine-pointer desktop only (keeps mobile touch buttery-smooth)
        var finePointer = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
        if (finePointer && !reduced && studio) {
            studio.addEventListener('pointermove', function (e) {
                var r = studio.getBoundingClientRect();
                var x = (e.clientX - r.left) / r.width;
                var y = (e.clientY - r.top) / r.height;
                var rx = (0.5 - y) * 7;
                var ry = (x - 0.5) * 8;
                studio.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
                studio.style.setProperty('--my', (y * 100).toFixed(1) + '%');
                studio.style.transform = 'perspective(900px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg)';
            });
            studio.addEventListener('pointerleave', function () {
                studio.style.transform = '';
            });
        }
    })();
    </script>
</section>
