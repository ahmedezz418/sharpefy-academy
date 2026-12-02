@php
    use App\Support\PublicSite;
    $user = auth()->user();
    $dashUrl = $user?->isStaff() ? '/admin' : ($user?->hasRole('teacher') ? '/panel' : '/learning');
    $dashKey = $user?->isStaff() ? 'admin_area' : ($user?->hasRole('teacher') ? 'teacher_area' : 'learning_area');
    $navigation = [
        ['url' => PublicSite::url().'#impact', 'key' => 'nav_vision'],
        ['url' => PublicSite::url('categories'), 'key' => 'categories'],
        ['url' => PublicSite::url('programs'), 'key' => 'nav_programs'],
        ['url' => PublicSite::url('teachers'), 'key' => 'nav_teachers'],
        ['url' => PublicSite::url('pricing'), 'key' => 'pricing'],
    ];
@endphp
<header class="public-header">
    <div class="public-header__row">
        <a href="{{ PublicSite::url() }}" class="public-brand">
            @include('partials.logo', ['size' => 44])
            <span class="public-brand__text">
                @if($locale !== 'ar')
                    <span class="public-brand__name" style="letter-spacing: 0.04em;"><span style="color:#6C63FF">S</span>HARPE<span style="color:#6C63FF">F</span>Y <span style="font-weight:600;opacity:.92">ACADEMY</span></span>
                @else
                    <span class="public-brand__name">{{ $siteName }}</span>
                @endif
                <span data-public-tagline>{{ __('public.tagline') }}</span>
            </span>
        </a>
        <nav class="public-header__nav" aria-label="{{ __('public.navigation') }}">
            @foreach($navigation as $link)
                <a href="{{ $link['url'] }}">{{ __('public.'.$link['key']) }}</a>
            @endforeach
        </nav>
        <div class="public-header__actions">
            @include('public.partials.header-actions')
        </div>
        <button id="mobileMenuBtn" class="public-icon-button" type="button" aria-label="{{ __('public.menu_open') }}" aria-expanded="false" aria-controls="mobileDrawer">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
</header>
<dialog id="mobileDrawer" class="public-menu" aria-label="{{ __('public.navigation') }}">
    <div class="public-menu__top">
        <span class="public-brand__name">{{ $siteName }}</span>
        <button id="closeMobileDrawer" class="public-icon-button" type="button" aria-label="{{ __('public.menu_close') }}" autofocus>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
        </button>
    </div>
    <nav class="public-menu__nav" aria-label="{{ __('public.navigation') }}">
        @foreach($navigation as $link)
            <a href="{{ $link['url'] }}">{{ __('public.'.$link['key']) }}</a>
        @endforeach
        @foreach(['methodology', 'pricing', 'about', 'contact'] as $key)
            <a href="{{ PublicSite::url($key) }}">{{ __('public.'.$key) }}</a>
        @endforeach
    </nav>
    <div class="public-menu__actions">@include('public.partials.header-actions')</div>
</dialog>
