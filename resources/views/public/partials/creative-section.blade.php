@php
    $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';
    $t = [
        'ar' => [
            'eyebrow' => 'منهجية شاربفاي للإتقان',
            'title' => 'أربع مراحل متكاملة تصنع فارقاً حقيقياً في مسارك',
            'hint' => 'مرّر لأسفل لاستكشاف المراحل',
            'unit' => 'المرحلة',
            'stages' => [
                ['استكشف', 'اختر المسار المهني المناسب لمستواك وأهدافك، مع وضوح كامل في المنهج والمخرجات والجدول الزمني.'],
                ['تعلّم', 'احضر الجلسات المباشرة التفاعلية مع نخبة من خبراء الصناعة والمدربين المعتمدين في بيئة عملية مركّزة.'],
                ['طبّق', 'نفّذ مشاريع واقعية قابلة للعرض في معرض أعمالك، واحصل على مراجعات مفصّلة وتوجيه مباشر.'],
                ['توثّق', 'احصل على شهادة أكاديمية شاربفاي المعتمدة برقم تحقق إلكتروني وانطلق بثقة نحو فرصك العالمية.'],
            ],
        ],
        'en' => [
            'eyebrow' => 'The Sharpefy Mastery Engine',
            'title' => 'Four structured stages built to accelerate real career growth',
            'hint' => 'Scroll to explore each stage',
            'unit' => 'Stage',
            'stages' => [
                ['Discover', 'Select a UK-accredited track matched to your goals, with transparent prerequisites, syllabus, and live cohort schedules.'],
                ['Master', 'Learn directly in live interactive cohorts led by vetted engineers, strategists, and senior practitioners.'],
                ['Build', 'Ship real-world capstone projects and receive line-by-line mentor feedback that turns knowledge into proof.'],
                ['Certify', 'Earn your cryptographically verifiable Sharpefy certificate and showcase your expertise to global employers.'],
            ],
        ],
        'fr' => [
            'eyebrow' => 'La méthode Sharpefy',
            'title' => 'Quatre étapes structurées pour accélérer votre carrière',
            'hint' => 'Faites défiler pour découvrir',
            'unit' => 'Étape',
            'stages' => [
                ['Découvrir', 'Choisissez un parcours accrédité UK adapté à vos objectifs, avec prérequis et programme détaillés.'],
                ['Maîtriser', 'Participez à des cohortes en direct animées par des experts et praticiens reconnus.'],
                ['Construire', 'Réalisez des projets concrets évalués par votre mentor pour prouver vos compétences.'],
                ['Certifier', 'Obtenez votre certificat Sharpefy vérifiable en ligne et valorisez votre expertise à l’international.'],
            ],
        ],
    ][$loc];
    $deg = fn ($a, $r) => [round(200 + $r * cos(deg2rad($a)), 2), round(200 + $r * sin(deg2rad($a)), 2)];
    $sq = function (float $offset, float $r) use ($deg) {
        return collect([0, 90, 180, 270])->map(fn ($a) => implode(',', $deg($a + $offset, $r)))->implode(' ');
    };
    $nodeAngles = [-90, 0, 90, 180];
@endphp

<section class="cr" data-creative aria-labelledby="cr-title" dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
    <style>
        .cr{--cr-violet:#6C63FF;--cr-pink:#FF6584;--cr-cyan:#00F5D4;--cr-bg:#05001F;position:relative;height:340vh;background:linear-gradient(180deg,var(--cr-bg) 0%,#0B0530 50%,var(--cr-bg) 100%);color:#F4F3FF;isolation:isolate}
        .cr__stage{position:sticky;top:0;height:100vh;min-height:620px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);align-items:center;gap:clamp(1rem,4vw,4rem);padding:5.5rem clamp(1rem,5vw,5rem) 3rem;overflow:hidden}
        .cr__glow{position:absolute;inset:0;z-index:-1;background:radial-gradient(60% 55% at 70% 50%,rgba(108,99,255,calc(.10 + var(--p,0) * .26)),transparent 70%),radial-gradient(45% 45% at 20% 80%,rgba(255,101,132,.22),transparent 70%)}
        .cr__grain{position:absolute;inset:0;z-index:-1;opacity:.5;background-image:radial-gradient(rgba(139,132,255,.22) 1px,transparent 1.5px);background-size:34px 34px;mask-image:radial-gradient(70% 70% at 60% 50%,#000,transparent);-webkit-mask-image:radial-gradient(70% 70% at 60% 50%,#000,transparent)}
        .cr__copy{display:flex;flex-direction:column;gap:1.25rem;min-width:0}
        .cr__eyebrow{display:inline-flex;align-items:center;gap:.6rem;font-size:.8rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--cr-cyan)}
        .cr__eyebrow::before{content:"";width:2.2rem;height:2px;border-radius:2px;background:linear-gradient(90deg,var(--cr-violet),var(--cr-cyan))}
        .cr__title{font-family:var(--font-display);font-weight:800;font-size:clamp(1.85rem,3.4vw,3.1rem);line-height:1.22;margin:0;max-width:18ch;color:#F4F3FF}
        html[lang="ar"] .cr__title{line-height:1.45}
        .cr__steps{position:relative;min-height:9.5rem;margin-top:.5rem}
        .cr__step{position:absolute;inset:0 auto auto 0;inline-size:100%;opacity:0;transform:translateY(18px);filter:blur(6px);transition:opacity .55s ease,transform .55s ease,filter .55s ease;pointer-events:none}
        .cr__step.is-on{opacity:1;transform:none;filter:none;pointer-events:auto}
        .cr__step-num{display:block;font-size:.85rem;font-weight:700;color:var(--cr-pink);margin-bottom:.35rem}
        .cr__step-name{display:block;font-family:var(--font-display);font-weight:800;font-size:clamp(2.4rem,5.8vw,4.4rem);line-height:1.22;background:linear-gradient(120deg,#FFFFFF 8%,#8B84FF 45%,#FF6584 78%,#00F5D4 100%);-webkit-background-clip:text;background-clip:text;color:transparent}
        .cr__step-text{margin:.5rem 0 0;max-width:38ch;font-size:1.02rem;line-height:1.8;color:#C8C5E8}
        .cr__rail{display:flex;gap:.5rem;margin-top:1rem}
        .cr__rail i{flex:1;height:4px;border-radius:4px;background:rgba(255,255,255,.12);overflow:hidden;position:relative}
        .cr__rail i::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,var(--cr-violet),var(--cr-pink),var(--cr-cyan));transform-origin:left center;transform:scaleX(var(--f,0))}
        html[dir="rtl"] .cr__rail i::after,.cr[dir="rtl"] .cr__rail i::after{transform-origin:right center}
        .cr__hint{font-size:.78rem;color:#9B97C7;display:flex;align-items:center;gap:.5rem;margin-top:.5rem}
        .cr__hint::after{content:"";width:2px;height:1.4rem;background:linear-gradient(var(--cr-cyan),transparent);animation:cr-drip 1.8s ease-in-out infinite}
        @keyframes cr-drip{0%{transform:scaleY(0);transform-origin:top}50%{transform:scaleY(1);transform-origin:top}51%{transform-origin:bottom}100%{transform:scaleY(0);transform-origin:bottom}}
        .cr__art{position:relative;justify-self:center;inline-size:min(100%,min(78vh,540px));aspect-ratio:1}
        .cr__svg{inline-size:100%;block-size:100%;overflow:visible}
        .cr__spin{transform-origin:200px 200px;transform:rotate(calc(var(--p,0) * 120deg))}
        .cr__draw{fill:none;stroke:var(--cr-violet);stroke-width:1.8;stroke-linejoin:round;stroke-linecap:round;stroke-dasharray:1;stroke-dashoffset:calc(1 - var(--d,0));opacity:calc(.25 + var(--d,0) * .75);filter:drop-shadow(0 0 calc(var(--d,0) * 7px) rgba(108,99,255,.95))}
        .cr__draw--soft{stroke:var(--cr-pink);stroke-width:1.2}
        .cr__fill{fill:var(--cr-violet);opacity:calc(var(--d,0) * .14)}
        .cr__node circle{fill:var(--cr-bg);stroke:rgba(244,243,255,.25);stroke-width:1.5;transition:stroke .4s,fill .4s,r .4s}
        .cr__node text{font:700 15px var(--font-sans,system-ui);fill:#9B97C7;text-anchor:middle;dominant-baseline:central;transition:fill .4s}
        .cr__node.is-on circle{stroke:var(--cr-cyan);fill:rgba(0,245,212,.16);r:20;filter:drop-shadow(0 0 10px rgba(0,245,212,.75))}
        .cr__node.is-on text{fill:#FFFFFF}
        .cr__core{fill:var(--cr-cyan);opacity:calc(var(--d,0));filter:drop-shadow(0 0 calc(var(--d,0) * 18px) rgba(0,245,212,1))}
        .cr__orbit{position:absolute;inset:0;pointer-events:none}
        .cr__dot{position:absolute;inset-inline-start:50%;inset-block-start:50%;inline-size:6px;block-size:6px;margin:-3px;border-radius:50%;background:var(--cr-cyan);box-shadow:0 0 12px 2px rgba(0,245,212,.7);transform:rotate(calc(var(--p,0) * 720deg + var(--o,0) * 1deg)) translateX(calc(var(--r,40) * 1%));opacity:calc(.3 + var(--p,0) * .7)}
        @media (max-width:860px){
            .cr{height:360vh}
            .cr__stage{grid-template-columns:1fr;grid-template-rows:auto auto;align-content:center;gap:1rem;padding:5rem 1.25rem 2rem}
            .cr__art{order:-1;inline-size:min(78vw,44vh)}
            .cr__title{max-width:none;font-size:clamp(1.5rem,6.4vw,2rem)}
            .cr__steps{min-height:10.5rem}
            .cr__step-text{font-size:.95rem;line-height:1.75}
            .cr__hint{display:none}
        }
        .cr:not(.cr--on),.cr.cr--static{height:auto}
        .cr:not(.cr--on) .cr__stage,.cr.cr--static .cr__stage{position:relative;height:auto;min-height:0}
        .cr:not(.cr--on),.cr.cr--static{--p:1}
        .cr:not(.cr--on) .cr__draw,.cr.cr--static .cr__draw,.cr:not(.cr--on) .cr__core,.cr.cr--static .cr__core,.cr:not(.cr--on) .cr__fill,.cr.cr--static .cr__fill{--d:1}
        .cr:not(.cr--on) .cr__steps,.cr.cr--static .cr__steps{min-height:0;display:grid;gap:1.1rem}
        .cr:not(.cr--on) .cr__step,.cr.cr--static .cr__step{position:static;opacity:1;transform:none;filter:none}
        .cr:not(.cr--on) .cr__step-name,.cr.cr--static .cr__step-name{font-size:clamp(1.6rem,4vw,2.2rem)}
        .cr:not(.cr--on) .cr__rail,.cr.cr--static .cr__rail,.cr:not(.cr--on) .cr__hint,.cr.cr--static .cr__hint,.cr:not(.cr--on) .cr__orbit,.cr.cr--static .cr__orbit{display:none}
        @media (prefers-reduced-motion:reduce){.cr__spin{transform:none}.cr__step{transition:none}.cr__hint::after{animation:none}}
    </style>

    <div class="cr__stage">
        <div class="cr__glow" aria-hidden="true"></div>
        <div class="cr__grain" aria-hidden="true"></div>

        <div class="cr__copy">
            <span class="cr__eyebrow">{{ $t['eyebrow'] }}</span>
            <h2 class="cr__title" id="cr-title">{{ $t['title'] }}</h2>
            <div class="cr__steps" aria-live="polite">
                @foreach ($t['stages'] as $i => $s)
                    <div class="cr__step {{ $i === 0 ? 'is-on' : '' }}" data-cr-step>
                        <span class="cr__step-num">{{ $t['unit'] }} {{ $i + 1 }} / 4</span>
                        <span class="cr__step-name">{{ $s[0] }}</span>
                        <p class="cr__step-text">{{ $s[1] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="cr__rail" aria-hidden="true"><i data-cr-rail></i><i data-cr-rail></i><i data-cr-rail></i><i data-cr-rail></i></div>
            <span class="cr__hint">{{ $t['hint'] }}</span>
        </div>

        <div class="cr__art" aria-hidden="true">
            <div class="cr__orbit">
                @foreach ([[0, 46], [90, 38], [180, 42], [270, 34], [45, 30], [225, 26]] as [$o, $r])
                    <span class="cr__dot" style="--o:{{ $o }};--r:{{ $r }}"></span>
                @endforeach
            </div>
            <svg class="cr__svg" viewBox="0 0 400 400" focusable="false">
                <g class="cr__spin">
                    <circle class="cr__draw" data-cr-draw="0" pathLength="1" cx="200" cy="200" r="178"/>
                    <polygon class="cr__draw" data-cr-draw="0" pathLength="1" points="{{ $sq(45, 178) }}"/>
                    <polygon class="cr__draw cr__draw--soft" data-cr-draw="1" pathLength="1" points="{{ $sq(0, 178) }}"/>
                    <polygon class="cr__fill" data-cr-draw="1" points="{{ $sq(0, 178) }}"/>
                    <circle class="cr__draw" data-cr-draw="2" pathLength="1" cx="200" cy="200" r="126"/>
                    <polygon class="cr__draw cr__draw--soft" data-cr-draw="2" pathLength="1" points="{{ $sq(22.5, 126) }}"/>
                    <polygon class="cr__draw cr__draw--soft" data-cr-draw="2" pathLength="1" points="{{ $sq(67.5, 126) }}"/>
                    <circle class="cr__draw" data-cr-draw="3" pathLength="1" cx="200" cy="200" r="74"/>
                    <polygon class="cr__draw" data-cr-draw="3" pathLength="1" points="{{ $sq(45, 74) }}"/>
                    <polygon class="cr__fill" data-cr-draw="3" points="{{ $sq(45, 74) }}"/>
                    <circle class="cr__core" data-cr-draw="3" cx="200" cy="200" r="14"/>
                </g>
                @foreach ($nodeAngles as $i => $a)
                    @php [$x, $y] = $deg($a, 178); @endphp
                    <g class="cr__node {{ $i === 0 ? 'is-on' : '' }}" data-cr-node transform="translate({{ $x }} {{ $y }})">
                        <circle r="15"/>
                        <text>{{ $i + 1 }}</text>
                    </g>
                @endforeach
            </svg>
        </div>
    </div>

    <script>
    (function () {
        var root = document.currentScript.closest('[data-creative]');
        if (!root) return;
        var steps = root.querySelectorAll('[data-cr-step]');
        var nodes = root.querySelectorAll('[data-cr-node]');
        var rails = root.querySelectorAll('[data-cr-rail]');
        var draws = root.querySelectorAll('[data-cr-draw]');
        var still = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (still) { root.classList.add('cr--static'); return; }
        root.classList.add('cr--on');
        var clamp = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; };
        var last = -1;
        function update() {
            var r = root.getBoundingClientRect();
            var span = r.height - window.innerHeight;
            var p = span > 0 ? clamp(-r.top / span) : 1;
            root.style.setProperty('--p', p.toFixed(4));
            var q = p * 4 * 0.92;
            draws.forEach(function (el) {
                var s = +el.getAttribute('data-cr-draw');
                el.style.setProperty('--d', clamp(q - s).toFixed(3));
            });
            rails.forEach(function (el, i) { el.style.setProperty('--f', clamp(q - i).toFixed(3)); });
            var idx = Math.min(3, Math.floor(q));
            if (idx !== last) {
                last = idx;
                steps.forEach(function (el, i) { el.classList.toggle('is-on', i === idx); });
                nodes.forEach(function (el, i) { el.classList.toggle('is-on', i <= idx); });
            }
        }
        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    })();
    </script>
</section>
