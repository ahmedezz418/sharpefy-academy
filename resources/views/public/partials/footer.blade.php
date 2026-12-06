@php
    use App\Support\PublicSite;
    $loc = app()->getLocale();
    $companyNo = config('academy.company_number') ?: __('academy.terms_pending');
    $registeredAddress = config('academy.registered_address') ?: __('academy.terms_pending');
    $contactEmail = config('academy.contact_email') ?: 'contact@sharpefy.com';
@endphp
<footer class="public-footer" aria-label="{{ __('public.footer_label') }}">
    <div class="public-footer__ornament" aria-hidden="true"><span>✦</span></div>
    <div class="public-footer__inner">
        <div class="public-footer__intro">
            <div>
                <p class="public-footer__eyebrow" dir="ltr">{{ __('academy.brand_tagline') }}</p>
                <p class="public-footer__headline">{{ $siteName }}</p>
            </div>
            <a class="public-footer__cta" href="{{ PublicSite::url('mini-briefs') }}">
                {{ __('academy.cta') }}
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
        </div>
        <div class="public-footer__grid">
            <div class="public-footer__brand">
                <a href="{{ PublicSite::url() }}" class="public-footer__logo">
                    @include('partials.logo', ['size' => 46])
                    <span dir="ltr" style="letter-spacing: 0.04em;"><span style="color:#6C63FF">S</span>HARPE<span style="color:#6C63FF">F</span>Y Academy</span>
                </a>
                <p>{{ __('academy.legal') }}</p>
                <p style="margin-top: .5rem; font-size: .82rem; color: var(--ink-secondary);">{{ __('academy.certificates') }}</p>
                <div class="flex flex-wrap gap-3 text-sm opacity-90" style="margin-top: .75rem;">
                    <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                    <span aria-hidden="true">·</span>
                    <a href="tel:+447578872555" dir="ltr">+44 7578 872555</a>
                </div>
                <p style="margin-top: .75rem; font-size: .78rem; color: var(--ink-secondary); line-height: 1.6;">
                    <strong>SHARPEFY LTD</strong> · {{ $loc === 'fr' ? 'N° d’immatriculation :' : 'Company No.:' }} {{ $companyNo }} · {{ $loc === 'fr' ? 'Adresse :' : 'Registered Address:' }} {{ $registeredAddress }}
                </p>
            </div>
            <nav class="public-footer__nav" aria-labelledby="footer-explore">
                <h2 id="footer-explore">{{ __('public.navigation') }}</h2>
                @foreach(['hubs', 'method', 'pricing', 'team', 'truth', 'founders'] as $key)
                    <a href="{{ PublicSite::url($key) }}">{{ __('academy.'.$key) }}</a>
                @endforeach
            </nav>
            <nav class="public-footer__nav" aria-labelledby="footer-academy">
                <h2 id="footer-academy">{{ __('public.brand') }}</h2>
                @foreach(['about', 'contact', 'faq', 'verify'] as $key)
                    <a href="{{ PublicSite::url($key) }}">{{ $key === 'contact' ? __('academy.contact') : __('public.'.$key) }}</a>
                @endforeach
            </nav>
            <nav class="public-footer__nav" aria-labelledby="footer-policies">
                <h2 id="footer-policies">{{ __('public.footer_policies') }}</h2>
                @foreach(['terms', 'privacy', 'refunds', 'safeguarding'] as $key)
                    <a href="{{ PublicSite::url('policies/'.$key) }}">{{ __('public.policy_'.$key) }}</a>
                @endforeach
            </nav>
        </div>
        <div class="public-footer__bottom">
            <p>© {{ date('Y') }} SHARPEFY LTD · SHARPEFY Academy · <span dir="ltr">{{ __('academy.brand_tagline') }}</span></p>
            <div class="public-footer__utilities">
                <button id="install-app" hidden>{{ __('public.install') }}</button>
                <a href="#content" class="public-footer__top">
                    {{ __('public.footer_back_top') }}
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg>
                </a>
            </div>
        </div>
    </div>
</footer>
