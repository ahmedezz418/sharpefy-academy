<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('learning.too_large') }}</title>
@include('partials.theme-head')
</head>
<body style="font-family:system-ui;max-width:42rem;margin:4rem auto;padding:1rem;line-height:1.5;overflow-wrap:anywhere">
    <h1>{{ __('learning.too_large') }}</h1><p>{{ __('learning.too_large_hint') }}</p>
    <a href="/dashboard" style="display:inline-flex;align-items:center;min-height:44px">{{ __('learning.back_dashboard') }}</a>
</body></html>
