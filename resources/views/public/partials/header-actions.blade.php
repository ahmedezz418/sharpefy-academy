@php use App\Support\PublicSite; @endphp
<div class="public-languages" role="group" aria-label="{{ __('public.language') }}">
    @foreach(['ar' => 'عربي', 'en' => 'EN', 'fr' => 'FR'] as $language => $label)
        <a href="{{ PublicSite::url($path, $language) }}" lang="{{ $language }}" hreflang="{{ $language }}" @if($locale === $language) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</div>
<button class="public-icon-button" type="button" data-public-theme aria-label="{{ __('public.theme_toggle') }}" aria-pressed="false"><span aria-hidden="true">◐</span></button>
@if($user)
    @if($user->hasRole('student'))<a href="/memberships" class="af-button af-button--ghost">{{ __('membership.account') }}</a>@endif
    <a href="{{ $dashUrl }}" class="af-button af-button--primary">{{ __('public.'.$dashKey) }}</a>
@else
    <a href="/login?lang={{ $locale }}" class="af-button af-button--ghost">{{ __('public.login') }}</a>
    <a href="{{ PublicSite::url('programs') }}" class="af-button af-button--primary">{{ __('public.start_action') }}</a>
@endif
