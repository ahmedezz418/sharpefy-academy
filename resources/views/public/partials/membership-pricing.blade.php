@php($activeMembership = auth()->check() ? app(\App\Services\BundleMemberships::class)->current(auth()->user()) : null)
<section class="membership-hero container">
    <span class="membership-eyebrow"><span aria-hidden="true">✦</span> {{ __('membership.eyebrow') }}</span>
    <h1>{{ __('membership.headline') }}</h1>
    <p>{{ __('membership.subtitle') }}</p>
    <span class="membership-currency">{{ __('membership.currency') }} <span aria-hidden="true">·</span> {{ __('membership.month') }}</span>
</section>
<section class="container membership-plans" aria-label="{{ __('membership.compare') }}">
@foreach(config('memberships.plans') as $key => $plan)
    @php($included = \App\Support\PublicSite::programs()->whereNotNull('membership_tier')->whereBetween('membership_tier', [1, $plan['tier']])->orderBy('id')->get(['id', 'title']))
    <article class="membership-plan {{ $key === 'plus' ? 'membership-plan--featured' : '' }}" aria-labelledby="plan-{{ $key }}">
        @if($key === 'plus')<span class="membership-recommended">{{ __('membership.recommended') }}</span>@endif
        <div class="membership-plan__top"><span class="membership-plan__icon" aria-hidden="true">{{ ['starter' => '✧', 'plus' => '✦', 'premium' => '❖'][$key] }}</span><span class="membership-plan__index" aria-hidden="true">0{{ $plan['tier'] }}</span></div>
        <h2 id="plan-{{ $key }}">{{ __('membership.'.$key) }}</h2>
        <p class="membership-plan__description">{{ __('membership.'.$key.'_desc') }}</p>
        <div class="membership-price"><bdi><span>€</span>{{ $plan['price_cents'] / 100 }}</bdi><span>{{ __('membership.month') }}</span></div>
        <ul class="membership-features">
            <li>{{ __('membership.access') }}</li>
            <li>{{ __('membership.progress') }}</li>
            @if($plan['tier'] > 1)<li>{{ __('membership.'.($plan['tier'] === 3 ? 'all' : 'lower')) }}</li>@endif
        </ul>
        <details class="membership-course-list"><summary>{{ __('membership.included') }} <span>{{ $included->count() }}</span></summary><ul>@foreach($included as $course)<li>{{ \App\Support\PublicSite::text($course, 'title') }}</li>@endforeach</ul></details>
        @guest
            <a class="af-button {{ $key === 'plus' ? 'af-button--primary' : 'af-button--secondary' }}" href="/login?lang={{ app()->getLocale() }}">{{ __('membership.login') }} <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
        @else
            @if($activeMembership)
                <a class="af-button af-button--secondary" href="/memberships">{{ __('membership.account') }}</a>
            @elseif(auth()->user()->hasRole('student') && ! auth()->user()->isChild())
                <form method="post" action="{{ route('memberships.checkout', $key) }}">@csrf<button type="submit" class="af-button {{ $key === 'plus' ? 'af-button--primary' : 'af-button--secondary' }}">{{ __('membership.choose') }} <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button></form>
            @else<p>{{ __('membership.student_only') }}</p>@endif
        @endguest
    </article>
@endforeach
</section>
<div class="container membership-terms"><p>{{ __('membership.manual') }}</p><p>{{ __('membership.live_note') }}</p><a href="/memberships" class="af-button af-button--ghost">{{ __('membership.account') }} <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a></div>
<section class="container membership-faq"><div><p class="af-kicker">{{ __('membership.eyebrow') }}</p><h2>{{ __('membership.faq') }}</h2></div><div><details open><summary>{{ __('membership.faq_access') }}</summary><p>{{ __('membership.faq_answer') }}</p></details><details><summary>{{ __('membership.month') }}</summary><p>{{ __('membership.manual') }}</p></details><details><summary>{{ __('membership.course_plans') }}</summary><p>{{ __('membership.live_note') }}</p></details></div></section>
