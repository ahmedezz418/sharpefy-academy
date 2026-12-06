@php
    $loc = app()->getLocale() === 'fr' ? 'fr' : 'en';
    $hostLeft = max(0, 30 - \App\Models\OrganizationRequest::where('kind', 'host')->whereIn('status', ['pending', 'approved'])->count());
    $spaceLeft = max(0, 3 - \App\Models\OrganizationRequest::where('kind', 'space')->whereIn('status', ['pending', 'approved'])->count());
@endphp
<section id="organizations">
    <h2>{{ __('academy.organizations') }}</h2>
    <p class="lead">{{ __('academy.organization_note') }}</p>

    <div class="academy-grid">
        <article class="academy-card">
            <h3>Host</h3>
            <p class="academy-meta">{{ $loc === 'fr' ? 'Vos programmes, vos clients, notre plateforme.' : 'Your programmes, your clients, our platform.' }}</p>
            <p>Start · 0 € · 9 %<br>Pro · 19 € · 6 %<br>Plus · 39 € · 3 %<br>Studio · 59 € · 0 %</p>
            <p class="academy-meta">{{ $loc === 'fr' ? 'Vous vendez plus de 650 € par mois ? Le plan suivant vous coûte moins cher.' : 'Selling more than €650 a month? The next plan costs you less.' }}</p>
            <p><span class="academy-badge">{{ $hostLeft > 0 ? ($loc === 'fr' ? "{$hostLeft}/30 · 3 mois offerts" : "{$hostLeft}/30 · 3 months free") : __('academy.offer_ended') }}</span></p>
        </article>

        <article class="academy-card">
            <h3>Access</h3>
            <p class="academy-meta">{{ $loc === 'fr' ? 'Tout le catalogue en autonomie, pour vos équipes ou vos clients.' : 'The full self-paced catalogue, for your teams or clients.' }}</p>
            <p>15 · 99 €<br>30 · 179 €<br>50 · 249 €<br>150 · 599 €<br>+4 € / {{ __('academy.learners') }}</p>
            <p><span class="academy-badge">{{ $loc === 'fr' ? '1 mois d’essai gratuit, jusqu’à 5 apprenants' : '1-month free trial, up to 5 learners' }}</span></p>
        </article>

        <article class="academy-card">
            <h3>Space</h3>
            <p class="academy-meta">{{ $loc === 'fr' ? 'Toutes les fonctionnalités sont incluses dans tous les plans.' : 'Every feature is included in every plan.' }}</p>
            <p>50 · 49 €<br>100 · 79 €<br>250 · 159 €<br>500 · 279 €<br>+0,50 € / {{ __('academy.learners') }}</p>
            <p><span class="academy-badge">{{ $spaceLeft > 0 ? ($loc === 'fr' ? "{$spaceLeft}/3 · 2 mois de pilote offerts" : "{$spaceLeft}/3 · free 2-month pilot") : __('academy.offer_ended') }}</span></p>
        </article>
    </div>

    <h3 style="margin-top:2rem;">{{ $loc === 'fr' ? 'Bientôt' : 'Coming soon' }}</h3>
    <div class="academy-grid">
        <article class="academy-card">
            <span class="academy-badge">{{ __('academy.soon') }}</span>
            <h3 style="margin-top:.6rem;">Bring</h3>
            <p style="margin:0;">{{ $loc === 'fr' ? 'Apportez votre programme, nous le publions dans notre catalogue. Partage des ventes 50/50.' : 'Bring your programme and we publish it in our catalogue. 50/50 revenue share.' }}</p>
        </article>
        <article class="academy-card">
            <span class="academy-badge">{{ __('academy.soon') }}</span>
            <h3 style="margin-top:.6rem;">Teach</h3>
            <p style="margin:0;">{{ $loc === 'fr' ? 'Devenez formateur Sharpefy.' : 'Become a Sharpefy trainer.' }}</p>
        </article>
        <article class="academy-card">
            <span class="academy-badge">{{ __('academy.soon') }}</span>
            <h3 style="margin-top:.6rem;">Partner</h3>
            <p style="margin:0;">{{ $loc === 'fr' ? 'Construisons un programme ensemble.' : 'Let’s build a programme together.' }}</p>
        </article>
    </div>

    <article class="academy-card" style="margin-block:1.5rem;border-color:rgba(0,245,212,.35);">
        <h3>{{ $loc === 'fr' ? 'Tarif Impact (-40 %)' : 'Impact Rate (40% off)' }}</h3>
        <p style="margin:0;">{{ __('academy.impact') }}</p>
    </article>

    @auth
        <form method="post" action="/academy/organizations" enctype="multipart/form-data" class="academy-form academy-card">@csrf
            <label>{{ __('academy.organization') }}<input name="organization" maxlength="255" required></label>
            <label>Host / Access / Space<select name="kind"><option value="host">Host</option><option value="access">Access</option><option value="space">Space</option></select></label>
            <label>Plan<select name="plan"><option value="start">Host · Start</option><option value="pro">Host · Pro</option><option value="plus">Host · Plus</option><option value="studio">Host · Studio</option><option value="standard">Access / Space</option></select></label>
            <label>{{ __('academy.learners') }}<input type="number" name="learners" min="1" max="100000" value="1" required></label>
            <label class="academy-check"><input type="checkbox" name="impact" value="1">{{ __('academy.impact') }}</label>
            <label>{{ __('academy.proof') }}<input type="file" name="proof" accept="application/pdf,image/png,image/jpeg"></label>
            <button class="af-button af-button--primary">{{ __('academy.apply') }}</button>
        </form>
    @else
        <a class="af-button af-button--primary" href="/login">{{ __('public.login') }} →</a>
    @endauth
</section>
