@php($loc = app()->getLocale() === 'fr' ? 'fr' : 'en')
<section>
    <div class="academy-card" style="margin-bottom:1.5rem;border-top:3px solid #FF6584;">
        @if($remaining <= 0)
            <h2>{{ $loc === 'fr' ? 'La cohorte fondatrice est complète. Merci aux 100 fondateurs.' : 'The founding cohort is full. Thank you to our 100 founders.' }}</h2>
            <p><a class="af-button af-button--primary" href="/{{ $loc }}/pricing">{{ $loc === 'fr' ? 'Découvrir le Sharpefy Pass' : 'Discover the Sharpefy Pass' }} →</a></p>
        @elseif(isset($launch) && !$launch->isOpen())
            <h2>{{ $loc === 'fr' ? "Les 100 premiers. Inscrivez-vous maintenant, commencez le 26 décembre. Places restantes : {$remaining}/100" : "The first 100. Sign up now, start on 26 December. Places left: {$remaining}/100" }}</h2>
        @else
            <h2>{{ $loc === 'fr' ? "Les 100 premiers. Rejoignez la cohorte fondatrice et commencez aujourd’hui. Places restantes : {$remaining}/100" : "The first 100. Join the founding cohort and start today. Places left: {$remaining}/100" }}</h2>
        @endif
        <p>{{ __('academy.founder_body') }}</p>
        <ul style="margin:1rem 0 0;padding-inline-start:1.2rem;color:var(--ink);line-height:1.8;">
            @if($loc === 'fr')
                <li>Un numéro de fondateur, de #001 à #100, qui reste à vous.</li>
                <li>Le premier mois du Sharpefy Pass offert.</li>
                <li>Ensuite 9 € par mois pendant 12 mois, au lieu de 15 €.</li>
                <li>Un Sharpmark Fondateur numéroté.</li>
                <li>Une place prioritaire aux Sharpcasts.</li>
            @else
                <li>A founder number, from #001 to #100, that stays yours.</li>
                <li>Your first month of the Sharpefy Pass free.</li>
                <li>Then €9 a month for 12 months, instead of €15.</li>
                <li>A numbered Founder Sharpmark.</li>
                <li>Priority seats at Sharpcasts.</li>
            @endif
        </ul>
    </div>

    @if($founder)
        <div class="academy-card">
            <p class="academy-number">#{{ str_pad($founder->number, 3, '0', STR_PAD_LEFT) }}</p>
            <p>{{ $loc === 'fr' ? "Bienvenue, fondateur #{$founder->number}." : "Welcome, founder #{$founder->number}." }}</p>
            <p>{{ __('academy.trial_until') }} : {{ $founder->trial_ends_at->format('d/m/Y') }}</p>
            <p class="academy-meta">{{ __('academy.renewal') }}</p>
            @if(!$founder->cancelled_at)
                <form method="post" action="/academy/founders/cancel">@csrf<button class="af-button af-button--secondary">{{ __('academy.cancel') }}</button></form>
            @else
                <p class="academy-badge">{{ __('academy.cancelled') }}</p>
            @endif
        </div>
    @elseif($remaining > 0)
        @auth
            <form class="academy-form academy-card" method="post" action="/academy/founders">@csrf
                <label class="academy-check"><input type="checkbox" name="consent" value="1" required>{{ __('academy.founder_benefits') }}</label>
                <button class="af-button af-button--primary">{{ __('academy.founder_claim') }}</button>
            </form>
        @else
            <div class="academy-actions">
                <a class="af-button af-button--primary" href="/register">{{ __('academy.founder_claim') }}</a>
            </div>
        @endauth
    @else
        <p class="academy-badge">{{ __('academy.sold_out') }}</p>
    @endif

    <article class="academy-card" style="margin-top:1.5rem;border-color:rgba(108,99,255,.35);">
        <h3>{{ $loc === 'fr' ? 'Transparence sur le paiement' : 'Payment transparency' }}</h3>
        <p style="margin:0;">{{ $loc === 'fr' ? 'Votre mois offert commence le jour où votre accès ouvre. Nous vous prévenons par e-mail 7 jours avant la fin. Sans action de votre part, le Sharpefy Pass continue à 9 € par mois. Vous pouvez annuler en un clic depuis votre compte, à tout moment.' : 'Your free month starts the day your access opens. We email you 7 days before it ends. If you do nothing, the Sharpefy Pass continues at €9 a month. You can cancel in one click from your account, at any time.' }}</p>
    </article>
</section>
