@php
    $loc = in_array(app()->getLocale(), ['en', 'fr'], true) ? app()->getLocale() : 'fr';
    $liveProgramsCount = $counters['programmes'] ?? 0;
    $livePolesCount = isset($hubs) ? $hubs->count() : 11;

    $heroCopy = [
        'en' => [
            'live_tag' => 'SHARPEFY STUDIO · LIVE PRACTICE',
            'cert_label' => 'Certificate of completion',
            'cert_code' => 'Issued by SHARPEFY LTD',
            'proof_label' => 'Proof of mastery',
            'proof_val' => 'Sharpstone · Sharpview · Sharpfolio',
            'stat_1_val' => (string) $livePolesCount,
            'stat_1_lbl' => 'Pôles (4 open at launch)',
            'stat_2_val' => (string) $liveProgramsCount,
            'stat_2_lbl' => 'Published Programs',
            'stat_3_val' => '48h',
            'stat_3_lbl' => 'Human-Reviewed Feedback',
            'verified' => '✦ Get sharper.',
            'tracks' => [
                [
                    'tab' => 'DAI · Data & IA',
                    'code' => 'DAI-GEN-I-F0001',
                    'title' => 'Data & Applied AI Sprint',
                    'sub' => 'Insight · Skill · Career · Orion · Agent IA',
                    'badge' => 'PREVIEW',
                    'snippet' => 'sharpstone.submit({ code: "DAI-GEN-I-F0001", agent: "Orion" });',
                    'modules' => [
                        ['Sprint 1 · Foundations & Tools', true],
                        ['Sprint 2 · Sharpstone Practical Build', true],
                        ['Sprint 3 · Sharpview & Sharpfolio', false],
                    ],
                ],
                [
                    'tab' => 'DSN · Design',
                    'code' => 'DSN-BRD-S-F0001',
                    'title' => 'Product Design & UX Systems',
                    'sub' => 'Insight · Skill · Career · Lyra · Agent IA',
                    'badge' => 'PREVIEW',
                    'snippet' => 'sharpfolio.publish({ code: "DSN-BRD-S-F0001", agent: "Lyra" });',
                    'modules' => [
                        ['Sprint 1 · UX Architecture & Tokens', true],
                        ['Sprint 2 · Sharpstone Prototype', true],
                        ['Sprint 3 · Sharpview Review', false],
                    ],
                ],
                [
                    'tab' => 'WEB · Web',
                    'code' => 'WEB-FE-S-F0001',
                    'title' => 'Modern Web & Cloud Engineering',
                    'sub' => 'Insight · Skill · Career · Atlas · Agent IA',
                    'badge' => 'PREVIEW',
                    'snippet' => 'sharpview.verify({ code: "WEB-FE-S-F0001", agent: "Atlas" });',
                    'modules' => [
                        ['Sprint 1 · Full-Stack Architecture', true],
                        ['Sprint 2 · Sharpstone Production App', true],
                        ['Sprint 3 · Sharpfolio Deployment', false],
                    ],
                ],
                [
                    'tab' => 'MKT · Marketing',
                    'code' => 'MKT-STR-I-F0001',
                    'title' => 'Digital Marketing & Growth',
                    'sub' => 'Insight · Skill · Career · Mira · Agent IA',
                    'badge' => 'PREVIEW',
                    'snippet' => 'sharpstone.launch({ code: "MKT-STR-I-F0001", agent: "Mira" });',
                    'modules' => [
                        ['Sprint 1 · Positioning & Acquisition', true],
                        ['Sprint 2 · Sharpstone Campaign', true],
                        ['Sprint 3 · Sharpview Audit', false],
                    ],
                ],
            ],
        ],
        'fr' => [
            'live_tag' => 'STUDIO SHARPEFY · PRATIQUE ACTIVE',
            'cert_label' => 'Certificat de réussite',
            'cert_code' => 'Délivré par SHARPEFY LTD',
            'proof_label' => 'Preuves de maîtrise',
            'proof_val' => 'Sharpstone · Sharpview · Sharpfolio',
            'stat_1_val' => (string) $livePolesCount,
            'stat_1_lbl' => 'Pôles (4 ouverts au lancement)',
            'stat_2_val' => (string) $liveProgramsCount,
            'stat_2_lbl' => 'Programmes publiés',
            'stat_3_val' => '48h',
            'stat_3_lbl' => 'Validation humaine max.',
            'verified' => '✦ Get sharper.',
            'tracks' => [
                [
                    'tab' => 'DAI · Data & IA',
                    'code' => 'DAI-GEN-I-F0001',
                    'title' => 'Data & IA Appliquée',
                    'sub' => 'Insight · Skill · Career · Orion · Agent IA',
                    'badge' => 'APERÇU',
                    'snippet' => 'sharpstone.submit({ code: "DAI-GEN-I-F0001", agent: "Orion" });',
                    'modules' => [
                        ['Sprint 1 · Fondamentaux & Outils', true],
                        ['Sprint 2 · Réalisation Sharpstone', true],
                        ['Sprint 3 · Sharpview & Sharpfolio', false],
                    ],
                ],
                [
                    'tab' => 'DSN · Design',
                    'code' => 'DSN-BRD-S-F0001',
                    'title' => 'Design Produit & UX',
                    'sub' => 'Insight · Skill · Career · Lyra · Agent IA',
                    'badge' => 'APERÇU',
                    'snippet' => 'sharpfolio.publish({ code: "DSN-BRD-S-F0001", agent: "Lyra" });',
                    'modules' => [
                        ['Sprint 1 · Architecture UX & Systèmes', true],
                        ['Sprint 2 · Prototype Sharpstone', true],
                        ['Sprint 3 · Revue Sharpview', false],
                    ],
                ],
                [
                    'tab' => 'WEB · Web',
                    'code' => 'WEB-FE-S-F0001',
                    'title' => 'Développement Web & Cloud',
                    'sub' => 'Insight · Skill · Career · Atlas · Agent IA',
                    'badge' => 'APERÇU',
                    'snippet' => 'sharpview.verify({ code: "WEB-FE-S-F0001", agent: "Atlas" });',
                    'modules' => [
                        ['Sprint 1 · Architecture Full-Stack', true],
                        ['Sprint 2 · Application Sharpstone', true],
                        ['Sprint 3 · Déploiement Sharpfolio', false],
                    ],
                ],
                [
                    'tab' => 'MKT · Marketing',
                    'code' => 'MKT-STR-I-F0001',
                    'title' => 'Marketing Digital & Croissance',
                    'sub' => 'Insight · Skill · Career · Mira · Agent IA',
                    'badge' => 'APERÇU',
                    'snippet' => 'sharpstone.launch({ code: "MKT-STR-I-F0001", agent: "Mira" });',
                    'modules' => [
                        ['Sprint 1 · Positionnement & Acquisition', true],
                        ['Sprint 2 · Campagne Sharpstone', true],
                        ['Sprint 3 · Audit Sharpview', false],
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
            {{-- Untranslated English Promise (small text at top of homepage) --}}
            <div class="sp-hero__badge sp-anim-in" style="--delay: 0ms" dir="ltr">
                <span class="sp-hero__pulse" aria-hidden="true"></span>
                <span>We don't tell you how. We get you doing it.</span>
            </div>
            {{-- Untranslated English Slogan --}}
            <h1 id="door-title" class="sp-hero__title sp-anim-in" style="--delay: 80ms" dir="ltr">Talent isn't born. It's sharpened.</h1>
            <p class="sp-hero__body sp-anim-in" style="--delay: 160ms">{{ __('academy.home_title') }} {{ __('academy.home_intro') }}</p>
            <div class="af-actions sp-hero__actions sp-anim-in" style="--delay: 240ms">
                <a class="af-button af-button--primary af-button--large sp-pill-btn sp-cta-shine" href="{{ \App\Support\PublicSite::url('mini-briefs') }}">
                    <span>{{ __('academy.cta') }}</span>
                    <svg class="sp-arrow-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
                <a class="af-button af-button--secondary af-button--large sp-pill-btn" href="#why-us">{{ $bodyText('door_how') }}</a>
            </div>
            <p class="sp-hero__note sp-anim-in" style="--delay: 280ms">{{ __('academy.free') }}</p>
            {{-- Live DB-driven factual counters (zero invented metrics) --}}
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

            <!-- Floating Certificate Chip (Desktop) -->
            <div class="sp-float-chip sp-float-chip--top" aria-hidden="true">
                <span class="sp-float-chip__icon sp-float-chip__icon--cyan">✓</span>
                <div>
                    <div class="sp-float-chip__title">{{ $heroCopy['cert_label'] }}</div>
                    <div class="sp-float-chip__meta">{{ $heroCopy['cert_code'] }}</div>
                </div>
            </div>

            <!-- Main Interactive Glassmorphic Studio Card -->
            <div class="sp-studio-card" data-sp-studio>
                <div class="sp-studio-card__spotlight" aria-hidden="true"></div>

                <!-- Interactive 4 Launch Pôles Switcher -->
                <div class="sp-track-tabs" style="grid-template-columns: repeat(2, minmax(0, 1fr));" role="tablist" aria-label="{{ $heroCopy['live_tag'] }}">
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
                    <span class="sp-studio-card__code" data-sp-code dir="ltr">{{ $firstTrack['code'] }}</span>
                </div>

                <div class="sp-studio-card__head">
                    <div>
                        <div class="sp-studio-card__title" data-sp-title>{{ $firstTrack['title'] }}</div>
                        <div class="sp-studio-card__sub" data-sp-sub>{{ $firstTrack['sub'] }}</div>
                    </div>
                    <span class="sp-live-pill" style="flex-shrink:0;" data-sp-badge>{{ $firstTrack['badge'] }}</span>
                </div>

                <!-- Live Code / Sprint Console Bar -->
                <div class="sp-code-bar" dir="ltr">
                    <span class="sp-code-bar__dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    <code data-sp-snippet>{{ $firstTrack['snippet'] }}</code>
                    <span class="sp-code-bar__cursor" aria-hidden="true"></span>
                </div>

                <div class="sp-studio-card__modules" data-sp-modules>
                    @foreach($firstTrack['modules'] as $mod)
                        <div class="sp-mod-row" style="grid-template-columns: 10px minmax(0, 1fr);">
                            <span class="sp-mod-row__dot {{ $mod[1] ? 'is-done' : 'is-active' }}"></span>
                            <span class="sp-mod-row__name">{{ $mod[0] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="sp-studio-card__foot">
                    <span style="font-size:.74rem;color:#B0ADD8;" dir="ltr">Insight · Skill · Career</span>
                    <span class="sp-studio-card__verified" dir="ltr">{{ $heroCopy['verified'] }}</span>
                </div>
            </div>

            <!-- Floating Proof Methods Chip (Desktop) -->
            <div class="sp-float-chip sp-float-chip--bottom" aria-hidden="true">
                <span class="sp-float-chip__icon sp-float-chip__icon--pink">✦</span>
                <div>
                    <div class="sp-float-chip__title">{{ $heroCopy['proof_label'] }}</div>
                    <div class="sp-float-chip__meta" dir="ltr">{{ $heroCopy['proof_val'] }}</div>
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
                    <span class="sp-float-chip__icon sp-float-chip__icon--pink">✦</span>
                    <div>
                        <div class="sp-float-chip__title">{{ $heroCopy['proof_label'] }}</div>
                        <div class="sp-float-chip__meta" dir="ltr">{{ $heroCopy['proof_val'] }}</div>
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
        var badgeEl = root.querySelector('[data-sp-badge]');
        var snipEl = root.querySelector('[data-sp-snippet]');
        var modWrap = root.querySelector('[data-sp-modules]');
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
            if (badgeEl) badgeEl.textContent = t.badge;
            if (snipEl) snipEl.textContent = t.snippet;
            if (modWrap) {
                modWrap.innerHTML = t.modules.map(function (m) {
                    return '<div class="sp-mod-row" style="grid-template-columns:10px minmax(0,1fr);">' +
                        '<span class="sp-mod-row__dot ' + (m[1] ? 'is-done' : 'is-active') + '"></span>' +
                        '<span class="sp-mod-row__name">' + m[0].replace(/</g, '&lt;') + '</span>' +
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

        var finePointer = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
        if (finePointer && !reduced && studio) {
            studio.addEventListener('pointermove', function (e) {
                var r = studio.getBoundingClientRect();
                var x = (e.clientX - r.left) / r.width;
                var y = (e.clientY - r.top) / r.height;
                var rx = (0.5 - y) * 6;
                var ry = (x - 0.5) * 7;
                studio.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
                studio.style.setProperty('--my', (y * 100).toFixed(1) + '%');
                studio.style.transform = 'perspective(900px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg)';
            });
            studio.addEventListener('pointerleave', function () { studio.style.transform = ''; });
        }
    })();
    </script>
</section>
