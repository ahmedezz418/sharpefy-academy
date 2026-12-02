@extends('layouts.public')
@section('content')
@php
    use App\Support\PublicSite;
    $locale = app()->getLocale();
    $p = $profile ?? $instructor ?? null;
    $citiesById = collect(config('cities', []))->keyBy('id');
    $cityObj = $p?->city ? $citiesById->get($p->city) : null;
    $cityLabel = $cityObj['names'][$locale] ?? $cityObj['names']['ar'] ?? ($p?->city ?? '');
    $displayName = $p?->display_name ?: ($p?->user?->name ?? $title);
    $headline = $p ? ($p->getTranslation('headline', $locale, false) ?: $p->getTranslation('headline', 'ar', false)) : '';
    $bio = $p ? ($p->getTranslation('bio', $locale, false) ?: $p->getTranslation('bio', 'ar', false)) : '';
    $qualifications = $p ? ($p->getTranslation('qualifications', $locale, false) ?: $p->getTranslation('qualifications', 'ar', false)) : '';
@endphp
<section class="hero">
    <div class="container">
        <p class="eyebrow"><a href="{{ PublicSite::url('teachers') }}" style="color:inherit;text-decoration:none">← {{ __('public.teachers') }}</a></p>
        <div class="af-inst-hero">
            <div class="af-inst-avatar af-inst-avatar--lg">
                @if($p && $p->derivative_path)
                    <img src="/{{ $locale }}/instructor-photos/{{ $p->id }}" alt="{{ $displayName }}">
                @else
                    <span>{{ mb_substr($displayName, 0, 1) }}</span>
                @endif
            </div>
            <div>
                <h1>{{ $displayName }}</h1>
                @if($headline)<p class="lead">{{ $headline }}</p>@endif
                <div class="af-inst-card__tags">
                    @if($cityLabel)
                        <span class="af-inst-city-badge">📍 {{ $cityLabel }} {{ $p?->country ? '· '.$p->country : '' }}</span>
                    @endif
                    @foreach(($p?->languages ?? ['ar']) as $langCode)
                        <span class="af-inst-tag" dir="ltr">{{ strtoupper($langCode) }}</span>
                    @endforeach
                    @if($p?->experience_years)
                        <span class="af-inst-tag">{{ $p->experience_years }}+ yrs</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
<section class="section">
    <div class="container two-col">
        <article class="card">
            <h2>{{ __('public.about') }}</h2>
            <p class="preline">{{ $bio }}</p>
            @if($qualifications)
                <h3 style="margin-top:1.5rem">{{ __('public.methodology') }}</h3>
                <p class="preline">{{ $qualifications }}</p>
            @endif
        </article>
        <aside class="card">
            <h2>{{ __('public.programs') }}</h2>
            <p class="muted">{{ __('public.programs_lead') }}</p>
            <p><a class="button button-gold" href="{{ PublicSite::url('programs') }}">{{ __('public.programs') }}</a></p>
        </aside>
    </div>
</section>
@endsection

