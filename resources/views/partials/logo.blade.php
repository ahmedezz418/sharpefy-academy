@php
    $variant = $variant ?? 'auto';
    $height = (int) ($size ?? 40);
    $width = $height;
    $stemColor = match ($variant) {
        'navy' => '#090524',
        'light' => '#FFFFFF',
        'mono' => 'currentColor',
        default => 'var(--af-text, #FFFFFF)',
    };
    $violetColor = match ($variant) {
        'mono' => 'currentColor',
        default => '#6C63FF',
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
    <!-- Official Sharpefy Academy Isometric Mark -->
    <path d="M16 18.5L48 4V11.5L16 26V18.5Z" fill="{{ $violetColor }}" />
    <path d="M16 29L48 14.5V22L24 33V55.5L16 60V29Z" fill="{{ $stemColor }}" />
    <path d="M27.5 34.8L34 31.8L48 39.8V47.3L26.5 58V50.4L39.6 43.7L27.5 36.8V34.8Z" fill="{{ $violetColor }}" />
</svg>
