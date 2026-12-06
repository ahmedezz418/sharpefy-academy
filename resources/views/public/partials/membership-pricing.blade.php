@php
    $loc = in_array(app()->getLocale(), ['ar', 'en', 'fr'], true) ? app()->getLocale() : 'en';
    $lifetimeLimit = (int) config('memberships.lifetime_cap', 200);
    $lifetimeSold = \App\Models\Invoice::where('membership_key', 'pass_a_vie')->whereIn('status', ['open', 'paid'])->count();
    $lifetimeRemaining = max(0, $lifetimeLimit - $lifetimeSold);
    $lifetimePct = $lifetimeLimit > 0 ? min(100, round(($lifetimeSold / $lifetimeLimit) * 100)) : 0;

    $copy = [
        'en' => [
            'eyebrow' => 'SHARPEFY Academy Passes',
            'headline' => 'Five clear passes — One price, zero surprises',
            'subtitle' => 'Access Insight, Skill, and Career programs with Sharpstone, Sharpview, and Sharpfolio proof of mastery',
            'monthly' => 'Monthly',
            'yearly' => 'Yearly',
            'per_month' => '/ month',
            'per_year' => '/ year',
            'one_time' => 'one-time',
            'popular' => 'Sharpefy Pass',
            'limited' => 'Limited to 200 seats',
            'remaining' => ':n / 200 seats remaining',
            'cta' => 'Choose Pass',
            'descs' => [
                'pass_insight' => 'Full access to all Insight programs across the academy',
                'pass_pole' => 'Complete access to 1 Pôle of your choice (Insight & Skill)',
                'sharpefy_pass' => 'Unlimited access across all 11 Pôles, Skill tracks & Sharpfolio',
                'pass_pro' => 'All Career tracks, Sharpstone & Sharpview reviews + Sharpview included and 30% off live cohorts',
                'pass_a_vie' => 'Lifetime access to SHARPEFY Academy — strictly capped at 200 founding seats',
            ],
            'features' => [
                'pass_insight' => ['All Insight programs', 'Guided Sprints', 'Self-paced programmes'],
                'pass_pole' => ['1 full Pôle unlocked', 'Insight + Skill programs', 'Sharpstone projects'],
                'sharpefy_pass' => ['All 11 Pôles unlocked', 'Insight & Skill tracks', 'Verified Sharpfolio'],
                'pass_pro' => ['Sharpview included · 30% off live cohorts', 'Human-reviewed AI Agent feedback (48h)', 'Sharpstone · Sharpview · Sharpfolio'],
                'pass_a_vie' => ['Everything in Sharpefy Pass forever', 'Limited to 200 lifetime places', 'All future Pôles & Agents included'],
            ],
        ],
        'fr' => [
            'eyebrow' => 'Les Pass SHARPEFY Academy',
            'headline' => 'Cinq pass clairs — Un seul prix, sans surprise',
            'subtitle' => 'Accédez aux programmes Insight, Skill et Career avec les preuves Sharpstone, Sharpview et Sharpfolio',
            'monthly' => 'Mensuel',
            'yearly' => 'Annuel',
            'per_month' => '/ mois',
            'per_year' => '/ an',
            'one_time' => 'une seule fois',
            'popular' => 'Sharpefy Pass',
            'limited' => 'Limité à 200 places',
            'remaining' => ':n / 200 places restantes',
            'cta' => 'Choisir ce Pass',
            'descs' => [
                'pass_insight' => 'Tous les programmes Insight, dans tous les pôles.',
                'pass_pole' => 'Tous les programmes Insight et Skill du pôle de votre choix.',
                'sharpefy_pass' => 'Tous les programmes Insight et Skill et les parcours Career, dans tous les pôles. Sharpview en option : 49 €.',
                'pass_pro' => 'Tout le Sharpefy Pass, avec la Sharpview incluse et -30 % sur les cohortes live.',
                'pass_a_vie' => 'Tout le Sharpefy Pass, pour toujours. 399 €, une seule fois. Limité à 200 places.',
            ],
            'features' => [
                'pass_insight' => ['Tous les programmes Insight', 'Sprints guidés', 'Programmes en autonomie'],
                'pass_pole' => ['1 Pôle complet au choix', 'Programmes Insight + Skill', 'Projets Sharpstone'],
                'sharpefy_pass' => ['Tous les Pôles débloqués', 'Insight, Skill & parcours Career', 'Sharpview en option : 49 €'],
                'pass_pro' => ['Sharpview incluse · -30 % sur les cohortes live', 'Retours Agent IA validés par humain (48h)', 'Sharpstone · Sharpview · Sharpfolio'],
                'pass_a_vie' => ['Tout le Sharpefy Pass pour toujours', 'Limité à 200 places à vie', 'Tous les futurs Pôles inclus'],
            ],
        ],
        'ar' => [
            'eyebrow' => 'اشتراكات SHARPEFY Academy',
            'headline' => 'خمسة اشتراكات واضحة بسعر واحد شفاف',
            'subtitle' => 'وصول كامل لبرامج Insight و Skill و Career مع أدلة الإثبات Sharpstone و Sharpview و Sharpfolio',
            'monthly' => 'شهري',
            'yearly' => 'سنوي',
            'per_month' => '/ شهرياً',
            'per_year' => '/ سنوياً',
            'one_time' => 'مرة واحدة',
            'popular' => 'الأكثر اختياراً',
            'limited' => 'محدود بـ 200 مكان فقط',
            'remaining' => 'المتبقي :n / 200 مكان',
            'cta' => 'اختر الاشتراك',
            'descs' => [
                'pass_insight' => 'وصول كامل لجميع برامج Insight في الأكاديمية',
                'pass_pole' => 'وصول كامل لقطب واحد من اختيارك (Insight و Skill)',
                'sharpefy_pass' => 'وصول غير محدود للأقطاب الـ 11 ومسارات Skill و Sharpfolio',
                'pass_pro' => 'جميع المسارات المهنية Career ومراجعات Sharpstone و Sharpview خلال 48 ساعة',
                'pass_a_vie' => 'وصول مدى الحياة إلى SHARPEFY Academy — محدود بـ 200 مكان فقط',
            ],
            'features' => [
                'pass_insight' => ['جميع برامج Insight', 'Sprints عملية منظمة', 'تقييمات Sharpview'],
                'pass_pole' => ['قطب كامل من اختيارك', 'برامج Insight و Skill', 'مشاريع Sharpstone'],
                'sharpefy_pass' => ['جميع الأقطاب الـ 11', 'مسارات Insight و Skill', 'ملف إنجاز Sharpfolio موثّق'],
                'pass_pro' => ['جميع المسارات المهنية الـ 23', 'ردود Agent IA بمراجعة بشرية خلال 48 ساعة', 'Sharpstone · Sharpview · Sharpfolio'],
                'pass_a_vie' => ['كل مزايا Pass Pro مدى الحياة', 'محدود بـ 200 مكان تأسيسي', 'جميع الأقطاب والوكلاء المستقبليين'],
            ],
        ],
    ][$loc];
@endphp

<section id="passes" class="section sp-passes-section" data-sp-passes aria-labelledby="sp-passes-title">
    <style>
        .sp-passes-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1.25rem; margin-bottom: 2rem; }
        .sp-billing-toggle { display: inline-flex; padding: 4px; border-radius: 9999px; background: var(--surface-elevated); border: 1px solid var(--line-gold); }
        .sp-billing-toggle button { appearance: none; border: 0; min-height: 40px; padding: 0.45rem 1.2rem; border-radius: 9999px; font: 700 0.84rem var(--font-display); background: transparent; color: var(--ink-secondary); cursor: pointer; transition: all .2s ease; }
        .sp-billing-toggle button.is-active { background: var(--grad-gold); color: #FFFFFF; box-shadow: var(--shadow-gold-btn); }
        .sp-passes-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.2rem; align-items: stretch; }
        .sp-pass-card { position: relative; display: flex; flex-direction: column; gap: 0.9rem; padding: 1.5rem; border-radius: 1.25rem; background: var(--grad-petrol-card); border: 1px solid var(--line); box-shadow: var(--public-shadow); transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease; }
        .sp-pass-card:hover { transform: translateY(-3px); border-color: var(--line-gold); box-shadow: var(--shadow-card-hover); }
        .sp-pass-card--featured { border-color: rgba(108, 99, 255, 0.72); box-shadow: 0 20px 44px -12px rgba(108, 99, 255, 0.35); }
        .sp-pass-card--lifetime { border-color: rgba(0, 245, 212, 0.55); background: linear-gradient(160deg, rgba(16, 12, 68, 0.92) 0%, rgba(7, 28, 42, 0.94) 100%); }
        [data-theme='light'] .sp-pass-card--lifetime { background: linear-gradient(160deg, #FFFFFF 0%, #F0FDFB 100%); }
        .sp-pass-badge { align-self: flex-start; padding: 0.25rem 0.7rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 800; color: #FFFFFF; background: var(--grad-gold); }
        .sp-pass-badge--cyan { color: #05001F; background: #00F5D4; }
        .sp-pass-name { margin: 0; font-family: var(--font-display); font-size: 1.18rem; font-weight: 800; color: var(--ink); }
        .sp-pass-desc { margin: 0; font-size: 0.82rem; line-height: 1.6; color: var(--ink-secondary); min-height: 2.6rem; }
        .sp-pass-price { display: flex; align-items: baseline; gap: 0.4rem; margin-block: 0.25rem; }
        .sp-pass-price strong { font-family: var(--font-display); font-size: 2rem; font-weight: 800; color: var(--ink); font-variant-numeric: tabular-nums; }
        .sp-pass-price span { font-size: 0.8rem; font-weight: 600; color: var(--ink-secondary); }
        .sp-lifetime-counter { padding: 0.65rem 0.75rem; border-radius: 0.75rem; background: rgba(0, 245, 212, 0.09); border: 1px solid rgba(0, 245, 212, 0.28); font-size: 0.75rem; font-weight: 700; color: var(--sp-cyan, #00F5D4); }
        [data-theme='light'] .sp-lifetime-counter { color: #0D9488; background: rgba(13, 148, 136, 0.08); }
        .sp-lifetime-bar { height: 6px; border-radius: 999px; background: rgba(255, 255, 255, 0.12); margin-top: 0.45rem; overflow: hidden; }
        .sp-lifetime-bar i { display: block; height: 100%; background: linear-gradient(90deg, #00F5D4, #6C63FF); border-radius: 999px; }
        .sp-pass-features { list-style: none; padding: 0; margin: 0.25rem 0 0.75rem; display: flex; flex-direction: column; gap: 0.45rem; font-size: 0.8rem; color: var(--ink-secondary); flex: 1; }
        .sp-pass-features li { display: flex; align-items: center; gap: 0.45rem; }
        .sp-pass-features li::before { content: '✓'; color: #00F5D4; font-weight: 900; }
        [data-theme='light'] .sp-pass-features li::before { color: #554AE8; }
    </style>

    <div class="container">
        <div class="sp-passes-head">
            <div class="polish-intro" style="margin-bottom: 0;">
                <p class="af-kicker">{{ $copy['eyebrow'] }}</p>
                <h2 id="sp-passes-title">{{ $copy['headline'] }}</h2>
                <p class="lead">{{ $copy['subtitle'] }}</p>
            </div>
            <div class="sp-billing-toggle" role="group" aria-label="{{ app()->getLocale() === 'fr' ? 'Période de facturation' : 'Billing cycle' }}">
                <button type="button" class="is-active" data-sp-bill="monthly">{{ $copy['monthly'] }}</button>
                <button type="button" data-sp-bill="yearly">{{ $copy['yearly'] }}</button>
            </div>
        </div>

        <div class="sp-passes-grid">
            @foreach(config('memberships.plans') as $key => $plan)
                @php
                    $isLifetime = ! empty($plan['one_time']);
                    $monthlyPrice = (int) round($plan['price_cents'] / 100);
                    $yearlyPrice = isset($plan['yearly_cents']) ? (int) round($plan['yearly_cents'] / 100) : null;
                @endphp
                <article class="sp-pass-card {{ !empty($plan['featured']) ? 'sp-pass-card--featured' : '' }} {{ $isLifetime ? 'sp-pass-card--lifetime' : '' }}">
                    @if(!empty($plan['featured']))
                        <span class="sp-pass-badge">{{ $copy['popular'] }}</span>
                    @elseif($isLifetime)
                        <span class="sp-pass-badge sp-pass-badge--cyan">{{ $copy['limited'] }}</span>
                    @endif

                    <h3 class="sp-pass-name" dir="ltr">{{ $plan['name'] }}</h3>
                    <p class="sp-pass-desc">{{ $copy['descs'][$key] ?? '' }}</p>

                    {{-- Price displayed ONCE only, strictly NO HT / TTC --}}
                    <div class="sp-pass-price">
                        <strong
                            data-sp-price
                            data-monthly="{{ $monthlyPrice }} €"
                            data-yearly="{{ $yearlyPrice ? $yearlyPrice.' €' : $monthlyPrice.' €' }}"
                        >{{ $monthlyPrice }} €</strong>
                        <span
                            data-sp-period
                            data-monthly="{{ $isLifetime ? $copy['one_time'] : $copy['per_month'] }}"
                            data-yearly="{{ $isLifetime ? $copy['one_time'] : $copy['per_year'] }}"
                        >{{ $isLifetime ? $copy['one_time'] : $copy['per_month'] }}</span>
                    </div>

                    @if($isLifetime)
                        <div class="sp-lifetime-counter">
                            <div>{{ $lifetimeRemaining === 0 ? __('membership.sold_out') : str_replace(':n', (string) $lifetimeRemaining, $copy['remaining']) }}</div>
                            <div class="sp-lifetime-bar"><i style="width: {{ max(4, 100 - $lifetimePct) }}%"></i></div>
                        </div>
                    @endif

                    <ul class="sp-pass-features">
                        @foreach($copy['features'][$key] ?? [] as $feat)
                            <li>{{ $feat }}</li>
                        @endforeach
                    </ul>

                    <a
                        class="af-button {{ !empty($plan['featured']) || $isLifetime ? 'af-button--primary' : 'af-button--secondary' }} af-button--full sp-pill-btn"
                        href="{{ auth()->check() ? '/memberships' : '/register' }}"
                    >
                        {{ $copy['cta'] }}
                    </a>
                </article>
            @endforeach
        </div>
    </div>

    <script>
    (function () {
        var root = document.currentScript.closest('[data-sp-passes]');
        if (!root) return;
        var btns = root.querySelectorAll('[data-sp-bill]');
        var prices = root.querySelectorAll('[data-sp-price]');
        var periods = root.querySelectorAll('[data-sp-period]');
        btns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.getAttribute('data-sp-bill');
                btns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                prices.forEach(function (el) { el.textContent = el.getAttribute('data-' + mode); });
                periods.forEach(function (el) { el.textContent = el.getAttribute('data-' + mode); });
            });
        });
    })();
    </script>
</section>
