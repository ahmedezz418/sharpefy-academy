@extends('layouts.public')
@push('styles')<link rel="stylesheet" href="/academy.css?v=20261206">@endpush
@section('content')
@php
    $loc = app()->getLocale() === 'fr' ? 'fr' : 'en';
    $pilotAgents = [
        'dai' => [
            'name' => 'Orion',
            'color' => '#6C63FF',
            'quote' => $loc === 'fr' ? '« Vous n’y connaissez rien ? Parfait, on commence là. »' : '“Know nothing about AI? Perfect, that’s where we start.”',
            'role' => $loc === 'fr' ? 'Prépare les programmes IA et automatisation, et fait les premiers retours sur vos briefs.' : 'Prepares the AI and automation programmes and gives first feedback on your briefs.',
        ],
        'mkt' => [
            'name' => 'Mira',
            'color' => '#F59E0B',
            'quote' => $loc === 'fr' ? '« Faites-vous remarquer, pour de bonnes raisons. »' : '“Get noticed, for the right reasons.”',
            'role' => $loc === 'fr' ? 'Prépare les programmes marketing et fait les premiers retours.' : 'Prepares the marketing programmes and gives first feedback.',
        ],
        'dsn' => [
            'name' => 'Lyra',
            'color' => '#FF6584',
            'quote' => $loc === 'fr' ? '« Une marque qu’on reconnaît au premier regard. »' : '“A brand people recognise at first sight.”',
            'role' => $loc === 'fr' ? 'Prépare les programmes design et branding, et fait les premiers retours.' : 'Prepares the design and branding programmes and gives first feedback.',
        ],
        'web' => [
            'name' => 'Atlas',
            'color' => '#00F5D4',
            'quote' => $loc === 'fr' ? '« Votre place sur le web, construite pour durer. »' : '“Your place on the web, built to last.”',
            'role' => $loc === 'fr' ? 'Prépare les programmes web et fait les premiers retours.' : 'Prepares the web programmes and gives first feedback.',
        ],
    ];
@endphp
<div class="academy-banner">
    <a href="/{{ $loc }}/founders">
        @if($remaining <= 0)
            {{ $loc === 'fr' ? 'La Cohorte fondatrice est complète. Merci aux 100 fondateurs.' : 'The founding cohort is full. Thank you to our 100 founders.' }}
        @elseif(!$launch->isOpen())
            {{ $loc === 'fr' ? 'Cohorte fondatrice : ouverture le 26 décembre' : 'Founding cohort: opening 26 December' }} · {{ __('academy.days', ['days' => $days]) }} · {{ __('academy.remaining', ['seats' => $remaining]) }}
        @else
            {{ $loc === 'fr' ? "Cohorte fondatrice : il reste {$remaining} places sur 100 · Devenir fondateur" : "Founding cohort: {$remaining} of 100 seats left · Become a founder" }}
        @endif
    </a>
</div>

<div class="container academy-page">
@if(session('status'))<p class="academy-alert" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<p class="academy-alert" role="alert">{{ $errors->first() }}</p>@endif

@if($page === 'home')
    <div class="academy-hero">
        <div>
            <p class="af-kicker" lang="en" dir="ltr">{{ __('academy.brand_promise') }}</p>
            <p>{{ __('academy.eyebrow') }}</p>
            <h1>{{ __('academy.home_title') }}</h1>
            <p class="lead">{{ __('academy.home_intro') }}</p>
            <div class="academy-actions">
                <a class="af-button af-button--primary" href="/{{ $loc }}/mini-briefs">{{ __('academy.cta') }}</a>
                <a class="af-button af-button--secondary" href="/{{ $loc }}/hubs">{{ __('academy.explore') }}</a>
            </div>
            <p class="academy-meta">{{ __('academy.free') }}</p>
        </div>
        <article class="academy-card">
            <span class="academy-badge">Brief n°001 · {{ __('academy.fictional') }}</span>
            <h2>Nora · {{ $loc === 'fr' ? 'Fleuriste' : 'Florist' }}</h2>
            <p>{{ config('mini-briefs.dai.mission.'.$loc) }}</p>
            <p><strong>{{ __('academy.deliverable') }}</strong><br>{{ config('mini-briefs.dai.deliverable.'.$loc) }}</p>
            <p class="academy-meta">Orion · {{ $loc === 'fr' ? 'Agent IA' : 'AI agent' }} · 48h</p>
            <a href="/{{ $loc }}/mini-briefs">{{ __('academy.cta') }} →</a>
        </article>
    </div>
    <section><h2>{{ __('academy.agency_title') }}</h2><p class="lead">{{ __('academy.agency_body') }}</p></section>
    <section><h2>{{ __('academy.explore') }}</h2><div class="academy-grid">@foreach($hubs->whereIn('slug',['dai','mkt','dsn','web']) as $hub)<article class="academy-card"><h3>{{ $hub->name }}</h3><p>{{ config('academy.agents.'.$hub->slug) }} · {{ $loc==='fr'?'Agent IA':'AI agent' }}</p><a href="/{{ $loc }}/hubs#{{ $hub->slug }}">{{ __('academy.explore') }} →</a></article>@endforeach</div></section>
    <section><h2>{{ __('academy.method_title') }}</h2><p>{{ __('academy.method_body') }}</p><a href="/{{ $loc }}/method">{{ __('academy.method') }} →</a></section>
    <section><h2>{{ __('academy.types_title') }}</h2><p>{{ __('academy.types_body') }}</p><p>{{ implode(' · ',__('academy.levels')) }}</p></section>
    @include('academy.founders')
    <section><h2>{{ __('academy.team_title') }}</h2><p>{{ __('academy.team_body') }}</p><a href="/{{ $loc }}/team">{{ __('academy.team') }} →</a></section>
    @include('academy.counters')
    <section><h2>{{ __('academy.organizations') }}</h2><p>{{ __('academy.organization_note') }}</p><a href="/{{ $loc }}/pricing#organizations">{{ __('academy.pricing') }} →</a></section>
    <section><h2>{{ __('academy.brief_title') }}</h2><p>{{ __('academy.brief_intro') }}</p><a class="af-button af-button--primary" href="/{{ $loc }}/mini-briefs">{{ __('academy.cta') }}</a><p dir="ltr">{{ __('academy.brand_tagline') }}</p></section>

@elseif($page === 'hubs')
    <p class="af-kicker">{{ __('academy.hubs') }}</p>
    <h1>{{ $loc === 'fr' ? 'Quatre pôles pour commencer. Un seul objectif : vous affûter.' : 'Four hubs to start. One goal: getting you sharper.' }}</h1>
    <p class="lead">{{ $loc === 'fr' ? 'Chaque pôle correspond à un métier de notre agence. Vous y apprenez ce que nous faisons pour nos clients, avec les mêmes outils.' : 'Each hub matches one of our agency’s crafts. You learn what we do for our clients, with the same tools.' }}</p>

    @foreach($hubs as $hub)
        <section id="{{ $hub->slug }}">
            <div style="display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:.75rem;">
                <h2 style="margin-bottom:.25rem;">{{ $hub->name }}</h2>
                @if(isset($pilotAgents[$hub->slug]))
                    <span class="academy-badge" style="border-color:{{ $pilotAgents[$hub->slug]['color'] }}66;color:{{ $pilotAgents[$hub->slug]['color'] }};">
                        {{ $pilotAgents[$hub->slug]['name'] }} · {{ $loc === 'fr' ? 'Agent IA' : 'AI agent' }}
                    </span>
                @else
                    <span class="academy-badge">{{ __('academy.soon') }}</span>
                @endif
            </div>
            @if(isset($pilotAgents[$hub->slug]))
                <p class="academy-meta" style="margin-top:.2rem;">{{ $pilotAgents[$hub->slug]['quote'] }}</p>
            @endif
            <div class="academy-grid">
                @foreach($programs->where('department_id', $hub->id) as $program)
                    @php
                        $levelIndex = array_search($program->level, ['F', 'P', 'E', 'X'], true);
                        $levelLabel = $levelIndex !== false ? __('academy.levels')[$levelIndex] : $program->level;
                        $includedPasses = $program->programme_type === 'Insight'
                            ? ($loc === 'fr' ? 'Pass Insight, Pass Pôle, Sharpefy Pass, Pass Pro, Pass À vie' : 'Insight Pass, Hub Pass, Sharpefy Pass, Pro Pass, Lifetime Pass')
                            : ($loc === 'fr' ? 'Pass Pôle, Sharpefy Pass, Pass Pro, Pass À vie' : 'Hub Pass, Sharpefy Pass, Pro Pass, Lifetime Pass');
                    @endphp
                    <article class="academy-card" style="display:flex;flex-direction:column;gap:.55rem;">
                        <div><code>{{ $program->code }}</code></div>
                        <h3>{{ $program->title }}</h3>
                        <p style="margin:0;font-size:.88rem;">
                            <strong>{{ $program->programme_type }}</strong> · {{ $levelLabel }} · {{ $program->weeks }} {{ __('academy.sprints') }} · {{ __('academy.self_paced') }}
                        </p>
                        <p style="margin:0;font-size:1.15rem;color:var(--ink);">
                            <strong>{{ number_format($program->price_cents / 100, 0) }} €</strong>
                        </p>
                        <p class="academy-meta" style="margin:0;font-size:.78rem;">
                            {{ $loc === 'fr' ? 'Inclus dans :' : 'Included in:' }} {{ $includedPasses }}
                        </p>
                        <div style="margin-top:auto;padding-top:.6rem;">
                            @if($launch->programmeOpen($program))
                                @auth
                                    <form method="post" action="/academy/purchase/{{ $program->code }}" style="display:inline-block;">
                                        @csrf
                                        <button class="af-button af-button--primary">{{ __('academy.start') }} · {{ number_format($program->price_cents / 100, 0) }} €</button>
                                    </form>
                                @else
                                    <a href="/login" class="af-button af-button--primary">{{ __('academy.start') }}</a>
                                @endauth
                                <a href="/{{ $loc }}/pricing" style="margin-inline-start:.65rem;font-size:.85rem;">Pass →</a>
                            @elseif($program->opening_at && now()->lt($program->opening_at))
                                <p style="margin:0 0 .5rem;"><span class="academy-badge">{{ __('academy.scheduled', ['date' => $program->opening_at->format('d/m/Y')]) }}</span></p>
                                <a href="/{{ $loc }}/mini-briefs?hub={{ $hub->slug }}">{{ __('academy.cta') }} →</a>
                            @else
                                <span class="academy-badge">{{ __('academy.soon') }}</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    <section id="career-paths">
        <h2>{{ __('academy.career') }}</h2>
        <p class="lead">{{ $loc === 'fr' ? 'Un parcours Career combine plusieurs programmes autour d’un métier, avec une remise automatique de -20 %.' : 'A Career path combines several programmes around a role, with an automatic 20% discount.' }}</p>
        <div class="academy-grid">
            @foreach($paths as $path)
                @php
                    $startIdx = array_search($path->start_level, ['F', 'P', 'E', 'X'], true);
                    $endIdx = array_search($path->end_level, ['F', 'P', 'E', 'X'], true);
                    $pathProgs = $path->programs()->get();
                    $rawCents = $pathProgs->sum('price_cents');
                    $discountedCents = $path->priceCents();
                @endphp
                <article class="academy-card" style="display:flex;flex-direction:column;gap:.55rem;">
                    <div><code>{{ $path->code }}</code></div>
                    <h3>{{ $path->name }}</h3>
                    <p style="margin:0;font-size:.88rem;">
                        Career · {{ $startIdx !== false ? __('academy.levels')[$startIdx] : $path->start_level }} → {{ $endIdx !== false ? __('academy.levels')[$endIdx] : $path->end_level }}
                    </p>
                    @if($discountedCents !== null && $rawCents > 0)
                        <p style="margin:0;font-size:1.05rem;color:var(--ink);">
                            <strong>{{ number_format($discountedCents / 100, 0) }} €</strong>
                            <span class="academy-meta" style="text-decoration:line-through;margin-inline:.35rem;">{{ number_format($rawCents / 100, 0) }} €</span>
                            <span class="academy-badge">-20 %</span>
                        </p>
                        <ul style="margin:.25rem 0 0;padding-inline-start:1.1rem;font-size:.84rem;color:var(--ink-secondary);line-height:1.6;">
                            @foreach($pathProgs as $included)
                                <li>{{ $included->title }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div style="margin-top:auto;padding-top:.5rem;"><span class="academy-badge">{{ __('academy.soon') }}</span></div>
                </article>
            @endforeach
        </div>
    </section>

@elseif($page === 'mini-briefs')
    <p class="af-kicker">{{ __('academy.eyebrow') }}</p>
    <h1>{{ __('academy.brief_title') }}</h1>
    <p class="lead">{{ __('academy.brief_intro') }}</p>
    <p class="academy-meta">{{ __('academy.parent_note') }}</p>
    <form class="academy-form academy-card" method="post" action="/{{ $loc }}/mini-briefs">@csrf
        <label>{{ __('academy.hub') }}<select name="hub" required>@foreach(config('mini-briefs') as $key => $definition)<option value="{{ $key }}" @selected(old('hub', request('hub')) === $key)>{{ strtoupper($key) }} · {{ $definition['title'][$loc] }}</option>@endforeach</select></label>
        <label>{{ __('academy.first_name') }}<input name="first_name" maxlength="100" value="{{ old('first_name') }}" autocomplete="given-name" required></label>
        <label>{{ __('academy.email') }}<input type="email" name="email" maxlength="255" value="{{ old('email') }}" autocomplete="email" required></label>
        <label class="academy-check"><input type="checkbox" name="adult_or_parent" value="1" required>{{ __('academy.adult') }}</label>
        <label class="academy-check"><input type="checkbox" name="consent" value="1" required>{{ __('academy.consent') }}</label>
        <input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
        <button class="af-button af-button--primary">{{ __('academy.cta') }}</button>
    </form>

@elseif($page === 'founders')
    <p class="af-kicker">{{ __('academy.founders') }}</p>
    <h1>{{ __('academy.founder_title') }}</h1>
    @include('academy.founders')

@elseif($page === 'truth')
    <p class="af-kicker">{{ __('academy.truth') }}</p>
    <h1>{{ __('academy.truth_title') }}</h1>
    <p class="lead">{{ __('academy.truth_intro') }}</p>
    @include('academy.counters')

    <section>
        <h2>{{ $loc === 'fr' ? 'Nos engagements' : 'Our commitments' }}</h2>
        <div class="academy-grid">
            @php
                $commitments = $loc === 'fr' ? [
                    'Nous ne publions jamais de faux avis ni de faux témoignages. Les témoignages viendront de vrais apprenants, avec leur accord.',
                    'Nous ne disons pas que nos certificats sont accrédités. Ils ne le sont pas.',
                    'Nos agents IA se présentent toujours comme des agents IA.',
                    'Nos prix sont publics. Pas de devis.',
                ] : [
                    'We never publish fake reviews or testimonials. Testimonials will come from real learners, with their consent.',
                    'We never claim our certificates are accredited. They are not.',
                    'Our AI agents always introduce themselves as AI agents.',
                    'Our prices are public. No quotes.',
                ];
            @endphp
            @foreach($commitments as $c)
                <article class="academy-card"><p style="margin:0;">{{ $c }}</p></article>
            @endforeach
        </div>
    </section>

    <section>
        <h2>{{ __('academy.journal') }}</h2>
        <div class="academy-grid">
            @foreach($journal as $entry)
                <article class="academy-card">
                    <span class="academy-badge"><time>{{ \Carbon\Carbon::parse($entry->publish_at)->format('d/m/Y') }}</time></span>
                    <p style="margin:.75rem 0 0;color:var(--ink);font-weight:600;">{{ json_decode($entry->title, true)[$loc] ?? '' }}</p>
                </article>
            @endforeach
        </div>
    </section>

@elseif($page === 'team')
    <p class="af-kicker">{{ __('academy.team') }}</p>
    <h1>{{ __('academy.team_title') }}</h1>
    <p class="lead">{{ __('academy.team_body') }}</p>

    <section>
        <h2>{{ $loc === 'fr' ? 'Les agents de lancement' : 'Launch AI agents' }}</h2>
        <div class="academy-grid">
            <article class="academy-card" style="border-top:3px solid #6C63FF;">
                <div style="display:flex;align-items:center;gap:.85rem;margin-bottom:.85rem;">
                    <span aria-hidden="true" style="width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#0B0820,#1E1B4B);border:1px solid #6C63FF88;display:inline-flex;align-items:center;justify-content:center;color:#A5B4FC;font-size:1.25rem;">✦</span>
                    <div>
                        <span class="academy-badge">{{ $loc === 'fr' ? 'Agent IA' : 'AI agent' }}</span>
                        <h3 style="margin:.35rem 0 0;">Sharp Core</h3>
                    </div>
                </div>
                <p style="margin:0;">{{ $loc === 'fr' ? 'Coordonne tous les agents et veille à la cohérence de la plateforme.' : 'Coordinates every agent and keeps the platform consistent.' }}</p>
            </article>

            @foreach($pilotAgents as $hubSlug => $ag)
                <article class="academy-card" style="border-top:3px solid {{ $ag['color'] }};">
                    <div style="display:flex;align-items:center;gap:.85rem;margin-bottom:.85rem;">
                        <span aria-hidden="true" style="width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#0B0820,#1E1B4B);border:1px solid {{ $ag['color'] }}88;display:inline-flex;align-items:center;justify-content:center;color:{{ $ag['color'] }};font-size:1.25rem;">★</span>
                        <div>
                            <span class="academy-badge" style="border-color:{{ $ag['color'] }}66;color:{{ $ag['color'] }};">{{ strtoupper($hubSlug) }} · {{ $loc === 'fr' ? 'Agent IA' : 'AI agent' }}</span>
                            <h3 style="margin:.35rem 0 0;">{{ $ag['name'] }}</h3>
                        </div>
                    </div>
                    <p style="margin:0 0 .5rem;">{{ $ag['role'] }}</p>
                    <p class="academy-meta" style="margin:0;">{{ $ag['quote'] }}</p>
                </article>
            @endforeach
        </div>
        <p class="academy-meta">{{ $loc === 'fr' ? 'Les autres agents (Vega, Nova, Altair, Aegis, Polaris, Sirius, Deneb) apparaissent quand leur pôle ouvre.' : 'The other agents (Vega, Nova, Altair, Aegis, Polaris, Sirius, Deneb) appear when their hub opens.' }}</p>
    </section>

    <section>
        <h2>{{ __('academy.humans') }}</h2>
        <div class="academy-grid">
            <article class="academy-card">
                <h3>{{ $loc === 'fr' ? '[Prénom Nom] · Fondatrice' : '[First name Last name] · Founder' }}</h3>
                <p style="margin:0;">{{ $loc === 'fr' ? 'Valide chaque programme, chaque Sharpstone et chaque décision qui touche aux juniors et aux paiements.' : 'Approves every programme, every Sharpstone and every decision about juniors and payments.' }}</p>
            </article>
            <article class="academy-card">
                <h3>{{ $loc === 'fr' ? 'Rejoindre l’équipe' : 'Join the team' }}</h3>
                <p>{{ $loc === 'fr' ? 'Vous voulez transmettre ? Les rôles de formateur et d’expert ouvriront plus tard. Laissez-nous votre e-mail.' : 'Want to share what you know? Trainer and expert roles will open later. Leave us your email.' }}</p>
                <a class="af-button af-button--secondary" href="/{{ $loc }}/contact">{{ __('academy.contact') }} →</a>
            </article>
        </div>
    </section>

@elseif($page === 'pricing')
    <p class="af-kicker">{{ __('academy.pricing') }}</p>
    <h1>{{ __('academy.price_title') }}</h1>
    <p class="lead">{{ __('academy.pass_note') }}</p>

    <div class="academy-actions" role="tablist" aria-label="{{ __('academy.pricing') }}" style="margin-block:1.5rem 2rem;">
        <button type="button" role="tab" id="tab-individuals" aria-selected="true" aria-controls="panel-individuals" class="af-button af-button--primary" data-pricing-tab="individuals">
            {{ $loc === 'fr' ? 'Pour vous' : 'For you' }}
        </button>
        <button type="button" role="tab" id="tab-organizations" aria-selected="false" aria-controls="panel-organizations" class="af-button af-button--secondary" data-pricing-tab="organizations">
            {{ $loc === 'fr' ? 'Pour les pros et organisations' : 'For pros & organisations' }}
        </button>
    </div>

    <div id="panel-individuals" role="tabpanel" aria-labelledby="tab-individuals">
        <section style="margin-top:0;">
            <h2>{{ $loc === 'fr' ? 'Programmes à l’unité' : 'Single programmes' }}</h2>
            <div class="academy-scroll">
                <table>
                    <thead><tr><th>{{ $loc === 'fr' ? 'Niveau' : 'Level' }}</th><th>{{ __('academy.self_paced') }}</th><th>{{ __('academy.live') }}</th></tr></thead>
                    <tbody>
                        @foreach([29, 49, 79, 99] as $i => $price)
                            <tr>
                                <td><strong>{{ __('academy.levels')[$i] }}</strong></td>
                                <td>{{ $price }} €</td>
                                <td><span class="academy-badge">{{ __('academy.soon') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="academy-meta">{{ $loc === 'fr' ? 'En autonomie : à votre rythme, avec les retours des agents IA. En live : avec une cohorte et un formateur (Prochainement).' : 'Self-paced: at your own pace, with feedback from AI agents. Live: with a cohort and a trainer (Coming soon).' }}</p>
        </section>

        <section>
            <h2>{{ __('academy.career') }}</h2>
            <p class="lead">{{ $loc === 'fr' ? 'Un parcours coûte le prix de ses programmes, moins 20 %.' : 'A path costs the price of its programmes, minus 20%.' }}</p>
            <div class="academy-grid">
                <article class="academy-card">
                    <code>DAI-AUT-C-E0001</code>
                    <h3>{{ $loc === 'fr' ? 'Spécialiste en automatisation IA' : 'AI Automation Specialist' }}</h3>
                    <p style="margin:0;color:var(--ink);"><strong>211 €</strong> <span class="academy-meta" style="text-decoration:line-through;">264 €</span> <span class="academy-badge">-20 %</span></p>
                </article>
                <article class="academy-card">
                    <code>MKT-STR-C-P0001</code>
                    <h3>{{ $loc === 'fr' ? 'Créer et lancer une marque en ligne' : 'Create and launch a brand online' }}</h3>
                    <p style="margin:0;color:var(--ink);"><strong>132 €</strong> <span class="academy-meta" style="text-decoration:line-through;">165 €</span> <span class="academy-badge">-20 %</span></p>
                </article>
            </div>
        </section>

        @include('public.partials.membership-pricing')
        <p class="academy-meta">{{ __('academy.sharpview_option') }} · {{ __('academy.pro_benefit') }}</p>
        <p class="academy-meta">{{ $loc === 'fr' ? 'Fondateurs : premier mois du Sharpefy Pass offert, puis 9 € par mois pendant 12 mois.' : 'Founders: first month of the Sharpefy Pass free, then €9 a month for 12 months.' }} <a href="/{{ $loc }}/founders">{{ __('academy.founders') }} →</a></p>
    </div>

    <div id="panel-organizations" role="tabpanel" aria-labelledby="tab-organizations" hidden>
        @include('academy.organizations')
    </div>

    @push('scripts')
    <script>
    (function () {
        var btns = document.querySelectorAll('[data-pricing-tab]');
        var pInd = document.getElementById('panel-individuals');
        var pOrg = document.getElementById('panel-organizations');
        function selectTab(name) {
            var isOrg = name === 'organizations';
            if (pInd) pInd.hidden = isOrg;
            if (pOrg) pOrg.hidden = !isOrg;
            btns.forEach(function (b) {
                var active = b.getAttribute('data-pricing-tab') === name;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
                b.classList.toggle('af-button--primary', active);
                b.classList.toggle('af-button--secondary', !active);
            });
        }
        btns.forEach(function (b) {
            b.addEventListener('click', function () { selectTab(b.getAttribute('data-pricing-tab')); });
        });
        if (window.location.hash === '#organizations') { selectTab('organizations'); }
    })();
    </script>
    @endpush

@elseif($page === 'method')
    <p class="af-kicker" lang="en" dir="ltr">{{ __('academy.brand_promise') }}</p>
    <h1>{{ __('academy.method_title') }}</h1>
    <p class="lead">{{ __('academy.method_body') }}</p>

    <section>
        <h2>{{ $loc === 'fr' ? 'Trois façons d’avancer' : 'Three ways to move forward' }}</h2>
        <div class="academy-grid">
            <article class="academy-card">
                <span class="academy-badge">Insight</span>
                <h3 style="margin-top:.75rem;">{{ $loc === 'fr' ? 'Comprendre' : 'Understand' }}</h3>
                <p style="margin:0;">{{ $loc === 'fr' ? 'Des programmes courts pour découvrir un sujet et savoir en parler. Validé par un quiz.' : 'Short programmes to discover a topic and talk about it with confidence. Validated by a quiz.' }}</p>
            </article>
            <article class="academy-card">
                <span class="academy-badge">Skill</span>
                <h3 style="margin-top:.75rem;">{{ $loc === 'fr' ? 'Savoir faire' : 'Be able to do it' }}</h3>
                <p style="margin:0;">{{ $loc === 'fr' ? 'Des Sprints pratiques sur des briefs réalistes. Validé par le travail que vous rendez.' : 'Hands-on Sprints on realistic briefs. Validated by your deliverables.' }}</p>
            </article>
            <article class="academy-card">
                <span class="academy-badge">Career</span>
                <h3 style="margin-top:.75rem;">{{ $loc === 'fr' ? 'Changer de niveau' : 'Level up' }}</h3>
                <p style="margin:0;">{{ $loc === 'fr' ? 'Plusieurs programmes réunis autour d’un métier, avec un Sharpstone final et un Sharpfolio.' : 'Several programmes built around a role, with a final Sharpstone and a Sharpfolio.' }}</p>
            </article>
        </div>
    </section>

    <section>
        <h2>{{ $loc === 'fr' ? 'Quatre niveaux' : 'Four levels' }}</h2>
        <div class="academy-grid">
            @php
                $levelsDesc = $loc === 'fr' ? [
                    ['Fondamentaux', 'Vous partez de zéro.'],
                    ['Praticien', 'Vous connaissez les bases et vous voulez produire.'],
                    ['Expert', 'Vous produisez déjà et vous voulez maîtriser.'],
                    ['Exécutif', 'Vous décidez et vous devez piloter.'],
                ] : [
                    ['Foundations', 'You are starting from scratch.'],
                    ['Practitioner', 'You know the basics and want to deliver.'],
                    ['Expert', 'You already deliver and want to master it.'],
                    ['Executive', 'You make decisions and need to lead.'],
                ];
            @endphp
            @foreach($levelsDesc as [$lvlName, $lvlText])
                <article class="academy-card"><h3>{{ $lvlName }}</h3><p style="margin:0;">{{ $lvlText }}</p></article>
            @endforeach
        </div>
    </section>

    <section>
        <h2>{{ $loc === 'fr' ? 'Le vocabulaire SHARPEFY' : 'The SHARPEFY vocabulary' }}</h2>
        <div class="academy-grid">
            @php
                $glossary = $loc === 'fr' ? [
                    ['Sprint', 'Une semaine de travail : un brief, un travail rendu, un retour.'],
                    ['Sharpstone', 'Le projet final d’un programme Skill ou d’un parcours Career.'],
                    ['Sharpview', 'La présentation de votre Sharpstone devant un expert. Réservée aux cohortes live et aux parcours Career.'],
                    ['Sharpmark', 'Le badge numérique qui prouve ce que vous avez fait : Sharpmark Insight ou Sharpmark Skill.'],
                    ['Sharpfolio', 'Votre portfolio de projets, prêt à montrer.'],
                    ['Sharp Passport', 'Votre profil vérifié, qui réunit vos Sharpmarks et votre Sharpfolio.'],
                    ['Sharp Edge', 'La distinction donnée aux meilleurs Sharpstones.'],
                    ['Sharpeo', 'Le nom des membres qui ont terminé un programme.'],
                    ['Sharpcast', 'Nos rendez-vous publics en ligne : démonstrations, échanges, présentations de projets.'],
                ] : [
                    ['Sprint', 'One week of work: a brief, a deliverable, feedback.'],
                    ['Sharpstone', 'The final project of a Skill programme or a Career path.'],
                    ['Sharpview', 'Presenting your Sharpstone to an expert. For live cohorts and Career paths only.'],
                    ['Sharpmark', 'The digital badge that proves what you did: Sharpmark Insight or Sharpmark Skill.'],
                    ['Sharpfolio', 'Your project portfolio, ready to show.'],
                    ['Sharp Passport', 'Your verified profile, bringing together your Sharpmarks and Sharpfolio.'],
                    ['Sharp Edge', 'The distinction awarded to the best Sharpstones.'],
                    ['Sharpeo', 'The name for members who have completed a programme.'],
                    ['Sharpcast', 'Our public online events: demos, talks, project showcases.'],
                ];
            @endphp
            @foreach($glossary as [$term, $def])
                <article class="academy-card"><h3 dir="ltr">{{ $term }}</h3><p style="margin:0;">{{ $def }}</p></article>
            @endforeach
        </div>
    </section>

    <section>
        <h2>{{ $loc === 'fr' ? 'Ce que vous obtenez' : 'What you earn' }}</h2>
        <div class="academy-scroll">
            <table>
                <thead><tr><th>Type</th><th>{{ $loc === 'fr' ? 'Preuves délivrées' : 'Proof awarded' }}</th></tr></thead>
                <tbody>
                    <tr><td><strong>Insight</strong></td><td>{{ $loc === 'fr' ? 'Sharpmark Insight + certificat de réussite' : 'Sharpmark Insight + certificate of completion' }}</td></tr>
                    <tr><td><strong>Skill</strong></td><td>{{ $loc === 'fr' ? 'Sharpmark Skill + certificat de réussite + votre Sharpstone dans votre Sharpfolio' : 'Sharpmark Skill + certificate of completion + your Sharpstone in your Sharpfolio' }}</td></tr>
                    <tr><td><strong>Career</strong></td><td>{{ $loc === 'fr' ? 'Certificat de réussite Career + Sharpfolio complet + Sharpview' : 'Career certificate of completion + full Sharpfolio + Sharpview' }}</td></tr>
                </tbody>
            </table>
        </div>
        <article class="academy-card" style="margin-top:1rem;border-color:rgba(0,245,212,.35);">
            <p style="margin:0;">{{ $loc === 'fr' ? 'Les certificats de réussite sont délivrés par SHARPEFY LTD. Ils attestent du travail réalisé sur la plateforme. Ce ne sont pas des diplômes et ils ne sont pas accrédités. Nos programmes s’inspirent du référentiel européen de compétences ESCO.' : 'Certificates of completion are issued by SHARPEFY LTD. They attest to the work completed on the platform. They are not degrees and are not accredited. Our programmes are inspired by the European ESCO skills framework.' }}</p>
        </article>
    </section>

    <section>
        <h2>{{ $loc === 'fr' ? 'Qui fait quoi' : 'Who does what' }}</h2>
        <article class="academy-card">
            <p style="margin:0;">{{ $loc === 'fr' ? 'Nos agents IA préparent les contenus, les briefs et les premiers retours. Une personne de l’équipe valide chaque programme avant publication, chaque Sharpstone et chaque Sharpview. Un agent IA se présente toujours comme un agent IA.' : 'Our AI agents prepare content, briefs and first feedback. A member of the team approves every programme before it goes live, every Sharpstone and every Sharpview. An AI agent always introduces itself as an AI agent.' }}</p>
        </article>
    </section>

@elseif($page === 'about')
    <p class="af-kicker">SHARPEFY Academy</p>
    <h1>{{ __('academy.about_title') }}</h1>
    <p class="lead">{{ __('academy.about_body') }}</p>
    <article class="academy-card" style="margin-top:1.5rem;">
        <p style="margin:0;"><strong>SHARPEFY LTD</strong> · {{ __('academy.legal') }}</p>
        <p class="academy-meta" style="margin:.5rem 0 0;">
            {{ $loc === 'fr' ? 'N° d’immatriculation :' : 'Company No.:' }} {{ config('academy.company_number') ?: __('academy.terms_pending') }} ·
            {{ $loc === 'fr' ? 'Adresse :' : 'Registered address:' }} {{ config('academy.registered_address') ?: __('academy.terms_pending') }}
        </p>
    </article>

@elseif($page === 'contact')
    <p class="af-kicker">{{ __('academy.contact') }}</p>
    <h1>{{ __('academy.contact') }}</h1>
    <p class="lead">{{ __('academy.contact_intro') }}</p>
    <p class="academy-meta">{{ config('academy.contact_email') ?: __('academy.terms_pending') }}</p>
    <form method="post" class="academy-form academy-card" action="/{{ $loc }}/contact">@csrf
        <label>{{ __('academy.first_name') }}<input name="first_name" required maxlength="100"></label>
        <label>{{ __('academy.email') }}<input name="email" type="email" required></label>
        <label>{{ $loc === 'fr' ? 'Sujet' : 'Topic' }}
            <select name="topic">
                <option value="learning">{{ $loc === 'fr' ? 'Apprendre' : 'Learning' }}</option>
                <option value="organizations">{{ __('academy.organizations') }}</option>
                <option value="juniors">{{ $loc === 'fr' ? 'Juniors et parents' : 'Juniors and parents' }}</option>
                <option value="other">{{ $loc === 'fr' ? 'Autre' : 'Other' }}</option>
            </select>
        </label>
        <label>Message<textarea name="message" required maxlength="10000"></textarea></label>
        <label class="academy-check"><input type="checkbox" name="consent" value="1" required>{{ __('academy.contact_consent') }}</label>
        <input hidden name="website" tabindex="-1" autocomplete="off">
        <button class="af-button af-button--primary">{{ __('academy.submit') }}</button>
    </form>

@elseif($page === 'faq')
    <p class="af-kicker">FAQ</p>
    <h1>{{ __('academy.faq_title') }}</h1>
    @foreach(__('academy.faq') as [$question, $answer])
        <details @if($loop->first) open @endif><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
    @endforeach
@endif
</div>
@endsection
