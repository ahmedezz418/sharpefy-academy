@php
    $variant = $variant ?? 'gold';
    $height = (int) ($size ?? 36);
    $width = $height;
    $gradId = 'sp-blade-grad-' . uniqid();
    $accentId = 'sp-blade-accent-' . uniqid();
    $bgFill = match ($variant) {
        'navy' => '#0E0A2E',
        'light' => 'rgba(255,255,255,0.14)',
        'mono' => 'currentColor',
        default => "url(#{$gradId})",
    };
    $glyphFill = match ($variant) {
        'mono' => '#05001F',
        default => "url(#{$accentId})",
    };
@endphp
<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 64 64"
    width="{{ $width }}"
    height="{{ $height }}"
    fill="none"
    class="af-brand-logo {{ $class ?? '' }}"
    aria-hidden="true"
    focusable="false"
>
    <defs>
        <linearGradient id="{{ $gradId }}" x1="6" y1="6" x2="58" y2="58" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#6C63FF" />
            <stop offset="52%" stop-color="#A855F7" />
            <stop offset="100%" stop-color="#FF6584" />
        </linearGradient>
        <linearGradient id="{{ $accentId }}" x1="16" y1="12" x2="48" y2="52" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#FFFFFF" />
            <stop offset="100%" stop-color="#00F5D4" />
        </linearGradient>
    </defs>
    <rect x="4" y="4" width="56" height="56" rx="16" fill="{{ $bgFill }}" />
    <rect x="5" y="5" width="54" height="54" rx="15" stroke="#FFFFFF" stroke-opacity="0.22" stroke-width="1.5" />
    <path
        d="M42.5 18H25.5C21.3579 18 18 21.3579 18 25.5C18 29.05 20.47 32.02 23.79 32.79L36.7 35.78C38.05 36.09 39 37.3 39 38.68C39 40.34 37.65 41.68 36 41.68H20.5L17.5 47H37.5C41.92 47 45.5 43.42 45.5 39C45.5 35.15 42.77 31.85 39 31.08L26.2 28.1C24.92 27.8 24 26.66 24 25.35C24 23.82 25.24 22.58 26.77 22.58H40L42.5 18Z"
        fill="{{ $glyphFill }}"
    />
    <circle cx="46" cy="18" r="2.75" fill="#00F5D4" />
</svg>
