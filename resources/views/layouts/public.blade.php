@php
    use App\Support\PublicSite;
    $locale = app()->getLocale();
    $path = $publicPath ?? '';
    $copyReady = config('public-site.copy_approved');
    $previewCopy = ! app()->environment('production') || $copyReady;
    $bodyText = fn ($key) => $previewCopy ? __('public.'.$key) : __('public.copy_pending');
    $rtl = $locale === 'ar';
    $siteName = __('public.brand');
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ $siteName }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ ($noindex ?? false) || ! app()->environment('production') ? 'noindex, nofollow' : 'index, follow' }}">
    <link rel="canonical" href="{{ PublicSite::url($path) }}">
    @foreach(['en', 'ar', 'fr'] as $language)
        <link rel="alternate" hreflang="{{ $language }}" href="{{ PublicSite::url($path, $language) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ PublicSite::url($path, 'en') }}">
    <link rel="manifest" href="/{{ $locale }}/manifest.webmanifest">
    @include('partials.theme-head')
    <link rel="icon" href="/brand/logo.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/app-192.png">
    @vite('resources/css/public.css')
    @stack('styles')
    <script src="/public-site.js?v={{ \App\Support\Theme::assetVersion() }}" type="module"></script>
    @isset($schema)<script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>@endisset
</head>
<body class="relative selection:bg-[#6C63FF] selection:text-white">
<a href="#content" class="skip-link">{{ __('public.skip') }}</a>

<!-- Ambient Sharpefy Glows (Electric Violet, Coral Pink & Neon Cyan) -->
<div class="pointer-events-none fixed inset-0 overflow-hidden z-0" aria-hidden="true">
    <div class="lantern-glow w-[520px] h-[520px] top-[-120px] {{ $rtl ? 'right-[-120px]' : 'left-[-120px]' }}" style="background: rgba(108, 99, 255, 0.22);"></div>
    <div class="lantern-glow w-[560px] h-[560px] top-[340px] {{ $rtl ? 'left-[-150px]' : 'right-[-150px]' }}" style="background: rgba(255, 101, 132, 0.16);"></div>
    <div class="lantern-glow w-[540px] h-[540px] top-[1850px] {{ $rtl ? 'right-[4%]' : 'left-[4%]' }}" style="background: rgba(0, 245, 212, 0.10);"></div>
    <div class="lantern-glow w-[500px] h-[500px] top-[3100px] {{ $rtl ? 'left-[6%]' : 'right-[6%]' }}" style="background: rgba(168, 85, 247, 0.16);"></div>
</div>

@include('public.partials.header')

@if(! $copyReady && auth()->user()?->isStaff())
    <aside class="preview-notice border-b text-xs py-2 text-center relative z-40">
        <div class="max-w-7xl mx-auto px-4">{{ __('public.draft_notice') }}</div>
    </aside>
@endif

<main id="content" class="relative z-10 min-h-screen" tabindex="-1">
    @yield('content')
</main>

@include('public.partials.footer')

@stack('scripts')
</body>
</html>
