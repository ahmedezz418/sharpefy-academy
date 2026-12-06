@php
    $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';
    $ag = [
        'en' => [
            'eyebrow' => 'Sharp Core · AI Ecosystem',
            'title' => 'Meet our AI Agents — always reviewed by humans',
            'subtitle' => '11 specialized Pôle Agents and 4 Academy Agents inspired by Sharp Core — Every learner review is drafted by an Agent IA and approved by our human team within 48 hours',
            'launch_label' => 'Active Launch Agents',
            'upcoming_label' => 'Opening Next Across the 11 Pôles:',
            'proof_title' => '3 Program Types · 3 Proof Methods',
            'agents' => [
                ['name' => 'Orion', 'pole' => 'DAI · Data & AI', 'code' => 'DAI-GEN-I-F0001', 'color' => '#6C63FF', 'desc' => 'Guides applied AI, LLM workflows, and data engineering sprints'],
                ['name' => 'Mira', 'pole' => 'MKT · Marketing & Growth', 'code' => 'MKT-STR-I-F0001', 'color' => '#F59E0B', 'desc' => 'Mentors acquisition strategy, positioning, and growth sprints'],
                ['name' => 'Lyra', 'pole' => 'DSN · Design & Product', 'code' => 'DSN-BRD-S-F0001', 'color' => '#FF6584', 'desc' => 'Coaches product UX, design systems, and Sharpfolio reviews'],
                ['name' => 'Atlas', 'pole' => 'WEB · Web & Digital Ecosystems', 'code' => 'WEB-FE-S-F0001', 'color' => '#00F5D4', 'desc' => 'Supports web architecture, code quality, and digital ecosystems.'],
            ],
            'academy_agents' => ['Quality · Agent IA', 'Assessment · Agent IA', 'Coaching · Agent IA', 'Partnerships · Agent IA'],
        ],
        'fr' => [
            'eyebrow' => 'Sharp Core · Écosystème IA',
            'title' => 'Nos Agents IA — toujours validés par l’équipe humaine',
            'subtitle' => '11 Agents de Pôles et 4 Agents transversaux inspirés de Sharp Core — Chaque retour d’un Agent IA passe par notre file de validation humaine sous 48h',
            'launch_label' => 'Agents de lancement actifs',
            'upcoming_label' => 'Prochainement sur les 11 Pôles :',
            'proof_title' => '3 Types de programmes · 3 Preuves de maîtrise',
            'agents' => [
                ['name' => 'Orion', 'pole' => 'DAI · Data & IA', 'code' => 'DAI-GEN-I-F0001', 'color' => '#6C63FF', 'desc' => 'Accompagne les sprints IA appliquée, LLM et ingénierie data.'],
                ['name' => 'Mira', 'pole' => 'MKT · Marketing digital & growth', 'code' => 'MKT-STR-I-F0001', 'color' => '#F59E0B', 'desc' => 'Structure la stratégie d’acquisition, le positionnement et la croissance.'],
                ['name' => 'Lyra', 'pole' => 'DSN · Design systems & branding', 'code' => 'DSN-BRD-S-F0001', 'color' => '#FF6584', 'desc' => 'Guide l’UX produit, les design systems et votre Sharpfolio.'],
                ['name' => 'Atlas', 'pole' => 'WEB · Web & écosystèmes digitaux', 'code' => 'WEB-FE-S-F0001', 'color' => '#00F5D4', 'desc' => 'Supervise l’architecture web complète, la qualité du code et les écosystèmes digitaux.'],
            ],
            'academy_agents' => ['Qualité · Agent IA', 'Évaluation · Agent IA', 'Accompagnement · Agent IA', 'Partenariats · Agent IA'],
        ],
        'ar' => [
            'eyebrow' => 'Sharp Core · منظومة الوكلاء الأذكياء',
            'title' => 'وكلاء الذكاء الاصطناعي — بمراجعة واعتماد بشري كامل',
            'subtitle' => '11 وكيلاً للأقطاب و4 وكلاء للأكاديمية مستوحون من الشخصية الرسمية Sharp Core. كل رد يُحضّره الوكيل يمر عبر مراجعة بشرية خلال 48 ساعة كحد أقصى',
            'launch_label' => 'وكلاء الإطلاق الأربعة',
            'upcoming_label' => 'الوكلاء القادمون مع فتح بقية الأقطاب الـ 11:',
            'proof_title' => '3 أنواع برامج · 3 طرق إثبات للمهارة',
            'agents' => [
                ['name' => 'Orion', 'pole' => 'البيانات والذكاء الاصطناعي', 'code' => 'DAI-GEN-I-F0001', 'color' => '#6C63FF', 'desc' => 'يوجّه مسارات الذكاء الاصطناعي التطبيقي وهندسة البيانات'],
                ['name' => 'Mira', 'pole' => 'التصميم وتجربة المستخدم', 'code' => 'UXD-SYS-S-F0002', 'color' => '#FF6584', 'desc' => 'يرافقك في تصميم المنتجات وبناء ملف Sharpfolio احترافي'],
                ['name' => 'Lyra', 'pole' => 'البرمجة والسحابة', 'code' => 'DEV-WEB-C-F0003', 'color' => '#00F5D4', 'desc' => 'يدعم هندسة البرمجيات ومراجعة الكود والنشر السحابي'],
                ['name' => 'Atlas', 'pole' => 'الأعمال والاستراتيجية', 'code' => 'BUS-GRW-S-F0004', 'color' => '#F59E0B', 'desc' => 'يرشدك في استراتيجيات السوق والقيادة ومؤشرات النمو'],
            ],
            'academy_agents' => ['الجودة · Agent IA', 'التقييم · Agent IA', 'المرافقة · Agent IA', 'الشراكات · Agent IA'],
        ],
    ][$loc];
    $upcoming = ['Vega', 'Nova', 'Altair', 'Aegis', 'Polaris', 'Sirius', 'Deneb'];
@endphp

<section id="agents" class="section polish-band" aria-labelledby="sp-agents-title">
    <style>
        .sp-agents-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; }
        .sp-agent-card { padding: 1.5rem; border-radius: 1.25rem; background: var(--grad-petrol-card); border: 1px solid var(--line); display: flex; flex-direction: column; gap: 0.75rem; transition: transform .2s ease, border-color .2s ease; }
        .sp-agent-card:hover { transform: translateY(-3px); border-color: var(--agent-c, #6C63FF); }
        .sp-agent-card__top { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .sp-sharp-core-avatar { width: 46px; height: 46px; border-radius: 14px; background: #0B0B14; border: 2px solid var(--agent-c, #6C63FF); display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 0 18px -4px var(--agent-c, #6C63FF); flex-shrink: 0; }
        .sp-agent-badge { padding: 0.22rem 0.6rem; border-radius: 999px; font-size: 0.68rem; font-weight: 800; letter-spacing: 0.04em; background: rgba(108, 99, 255, 0.16); border: 1px solid rgba(139, 132, 255, 0.35); color: #D8D5FF; }
        [data-theme='light'] .sp-agent-badge { color: #554AE8; background: rgba(85, 74, 232, 0.09); }
        .sp-agent-name { margin: 0; font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; color: var(--ink); display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
        .sp-agent-pole { font-size: 0.78rem; font-weight: 700; color: var(--agent-c, #6C63FF); }
        .sp-agent-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.72rem; color: var(--ink-secondary); opacity: 0.85; }
        .sp-agents-meta { margin-top: 1.75rem; display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center; padding: 1rem 1.25rem; border-radius: 1rem; background: var(--surface-elevated); border: 1px solid var(--line); }
        .sp-meta-pill { padding: 0.3rem 0.75rem; border-radius: 999px; font-size: 0.76rem; font-weight: 700; background: var(--surface-card); border: 1px solid var(--line); color: var(--ink); }
    </style>

    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">{{ $ag['eyebrow'] }}</p>
            <h2 id="sp-agents-title">{{ $ag['title'] }}</h2>
            <p class="lead">{{ $ag['subtitle'] }}</p>
        </div>

        <div class="sp-agents-grid">
            @foreach($ag['agents'] as $a)
                <article class="sp-agent-card" style="--agent-c: {{ $a['color'] }};">
                    <div class="sp-agent-card__top">
                        {{-- Sharp Core faceless helmet silhouette with pole accent --}}
                        <span class="sp-sharp-core-avatar" aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 32 32" fill="none">
                                <path d="M16 4C10.5 4 7 8 7 13.5V17C7 20.5 10.5 23 16 23C21.5 23 25 20.5 25 17V13.5C25 8 21.5 4 16 4Z" fill="#161626" stroke="{{ $a['color'] }}" stroke-width="1.8"/>
                                <rect x="10" y="12" width="12" height="4.5" rx="2.2" fill="{{ $a['color'] }}"/>
                                <path d="M9 28C9 24.8 12.1 23 16 23C19.9 23 23 24.8 23 28" stroke="#FFFFFF" stroke-opacity=".75" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span class="sp-agent-badge" dir="ltr">Agent IA</span>
                    </div>
                    <h3 class="sp-agent-name" dir="ltr">{{ $a['name'] }} <span style="font-size:.74rem;font-weight:700;opacity:.75">· Agent IA</span></h3>
                    <div class="sp-agent-pole">{{ $a['pole'] }}</div>
                    <p style="margin:0;font-size:.86rem;line-height:1.65;color:var(--ink-secondary);">{{ $a['desc'] }}</p>
                    <div class="sp-agent-code" dir="ltr">{{ $a['code'] }}</div>
                </article>
            @endforeach
        </div>

        <div class="sp-agents-meta">
            <strong style="font-size:.82rem;">{{ $ag['upcoming_label'] }}</strong>
            @foreach($upcoming as $name)
                <span class="sp-meta-pill" dir="ltr">{{ $name }} · Agent IA</span>
            @endforeach
        </div>

        <div class="sp-agents-meta" style="margin-top: .85rem;">
            <strong style="font-size:.82rem;">{{ $ag['proof_title'] }}:</strong>
            <span class="sp-meta-pill" dir="ltr">{{ __('academy.programme_types') }}</span>
            <span class="sp-meta-pill" dir="ltr">Sharpstone · Sharpview · Sharpfolio</span>
            @foreach($ag['academy_agents'] as $aa)
                <span class="sp-meta-pill">{{ $aa }}</span>
            @endforeach
        </div>
    </div>
</section>
