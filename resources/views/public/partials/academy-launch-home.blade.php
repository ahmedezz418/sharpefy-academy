@php
    use App\Support\PublicSite;
    $loc = in_array(app()->getLocale(), ['en', 'fr'], true) ? app()->getLocale() : 'fr';
    $foundersRemaining = $remaining ?? 100;
    $foundersTaken = max(0, 100 - $foundersRemaining);
    $foundersPct = min(100, max(6, $foundersTaken));
    $launchCounters = $counters ?? [];
@endphp

<section class="section polish-band" id="first-brief" aria-labelledby="first-brief-title">
    <div class="container sp-launch-split">
        <div class="polish-intro" style="margin-bottom: 0;">
            <p class="af-kicker">{{ __('academy.eyebrow') }}</p>
            <h2 id="first-brief-title">{{ __('academy.brief_title') }}</h2>
            <p class="lead">{{ __('academy.brief_intro') }}</p>
            <div class="af-actions" style="margin-top: 1.4rem;">
                <a class="af-button af-button--primary sp-pill-btn sp-cta-shine" href="{{ PublicSite::url('mini-briefs') }}">
                    {{ __('academy.cta') }}
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            </div>
            <p class="sp-hero__note" style="margin-top: 0.9rem;">{{ __('academy.free') }}</p>
        </div>

        <article class="af-card sp-brief-card">
            <div class="sp-brief-card__top">
                <span class="sp-brief-badge">Brief n°001 · {{ __('academy.fictional') }}</span>
                <span class="sp-brief-agent">Orion · {{ $loc === 'fr' ? 'Agent IA' : 'AI agent' }} · 48h</span>
            </div>
            <h3 class="sp-brief-card__title">Nora · {{ $loc === 'fr' ? 'Fleuriste' : 'Florist' }}</h3>
            <p class="sp-brief-card__mission">{{ config('mini-briefs.dai.mission.'.$loc) }}</p>
            <div class="sp-brief-card__deliverable">
                <span class="sp-brief-card__label">{{ __('academy.deliverable') }}</span>
                <p>{{ config('mini-briefs.dai.deliverable.'.$loc) }}</p>
            </div>
            <div class="sp-brief-card__foot">
                <a class="sp-inline-link" href="{{ PublicSite::url('mini-briefs') }}">
                    {{ __('academy.cta') }}
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </article>
    </div>
</section>

<section class="section" id="founders" aria-labelledby="founders-title">
    <div class="container sp-launch-split">
        <div class="polish-intro" style="margin-bottom: 0;">
            <p class="af-kicker">
                {{ __('academy.founders') }}
                @if(isset($launch) && ! $launch->isOpen() && isset($days))
                    · {{ __('academy.days', ['days' => $days]) }}
                @endif
            </p>
            <h2 id="founders-title">{{ __('academy.founder_title') }}</h2>
            <p class="lead">{{ __('academy.founder_body') }}</p>
            <p class="sp-founder-benefits">{{ __('academy.founder_benefits') }}</p>
            <div class="af-actions" style="margin-top: 1.4rem;">
                <a class="af-button af-button--primary sp-pill-btn" href="{{ PublicSite::url('founders') }}">{{ __('academy.founder_claim') }}</a>
                <a class="af-button af-button--ghost sp-pill-btn" href="{{ PublicSite::url('hubs') }}">{{ __('academy.explore') }} →</a>
            </div>
        </div>

        <article class="af-card sp-founder-card">
            <div class="sp-founder-card__meter">
                <div class="sp-founder-card__meter-head">
                    <span class="af-kicker" style="margin: 0;">{{ __('academy.founders') }}</span>
                    <strong class="numeric">{{ __('academy.remaining', ['seats' => $foundersRemaining]) }}</strong>
                </div>
                <div class="sp-founder-bar" aria-hidden="true"><i style="width: {{ $foundersPct }}%"></i></div>
            </div>

            <div class="sp-founder-card__divider"></div>

            <h3 style="margin: 0 0 0.5rem;">{{ __('academy.types_title') }}</h3>
            <p style="margin: 0 0 1rem; color: var(--ink-secondary); line-height: 1.7;">{{ __('academy.types_body') }}</p>
            <div class="sp-level-pills">
                @foreach(__('academy.levels') as $lvl)
                    <span class="sp-level-pill">{{ $lvl }}</span>
                @endforeach
            </div>
        </article>
    </div>
</section>

@if(count($launchCounters))
<section class="section polish-band" id="truth" aria-labelledby="truth-title">
    <div class="container">
        <div class="polish-section-heading">
            <div class="polish-intro" style="margin-bottom: 0;">
                <p class="af-kicker">{{ __('academy.truth') }}</p>
                <h2 id="truth-title">{{ __('academy.truth_title') }}</h2>
                <p class="lead">{{ __('academy.truth_intro') }}</p>
            </div>
            <a class="af-button af-button--ghost sp-pill-btn" href="{{ PublicSite::url('truth') }}">{{ __('academy.truth') }} →</a>
        </div>
        <div class="sp-truth-grid">
            @foreach($launchCounters as $key => $value)
                <article class="af-card sp-truth-card">
                    <span class="sp-truth-card__value numeric">{{ $value }}</span>
                    <p class="sp-truth-card__label">{{ __('academy.counter_'.$key) }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section" id="organizations" aria-labelledby="organizations-title">
    <div class="container">
        <div class="sp-org-banner">
            <div>
                <p class="af-kicker">{{ __('academy.organizations') }}</p>
                <h2 id="organizations-title">{{ __('academy.organizations') }}</h2>
                <p class="lead" style="margin: 0.5rem 0 1.1rem; max-width: 640px;">{{ __('academy.organization_note') }}</p>
                <div class="sp-level-pills">
                    <span class="sp-level-pill">Host</span>
                    <span class="sp-level-pill">Access</span>
                    <span class="sp-level-pill">Space</span>
                    <span class="sp-level-pill">Impact -40%</span>
                </div>
            </div>
            <div class="af-actions" style="flex-shrink: 0;">
                <a class="af-button af-button--secondary sp-pill-btn" href="{{ PublicSite::url('pricing') }}#organizations">{{ __('academy.pricing') }} →</a>
            </div>
        </div>
    </div>
</section>
