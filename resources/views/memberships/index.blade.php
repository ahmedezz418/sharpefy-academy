@extends('layouts.public')
@section('content')
<section class="container section membership-account">
    <p class="af-kicker">{{ __('membership.eyebrow') }}</p>
    <h1>{{ __('membership.account') }}</h1>
    @if($membership)
        <div class="membership-summary af-card">
            <span class="af-chip">{{ __('membership.active') }}</span>
            <h2>{{ __('membership.'.$membership->plan_key) }}</h2>
            <p>{{ __('membership.access_until') }} <time datetime="{{ $membership->ends_at->toIso8601String() }}">{{ $membership->ends_at->format('Y-m-d H:i') }} UTC</time></p>
            <p>{{ __('membership.manual') }}</p>
            <a class="af-button af-button--primary" href="/learning">{{ __('membership.my_courses') }}</a>
        </div>
    @else
        <div class="membership-summary af-card"><p>{{ __('membership.no_active') }}</p><a class="af-button af-button--primary" href="/{{ app()->getLocale() }}/pricing">{{ __('membership.compare') }}</a></div>
    @endif
    @foreach($pending as $invoice)
        <div class="membership-summary af-card">
            <p>{{ __('membership.pending') }} · {{ $invoice->number }}</p>
            <a class="af-button af-button--primary" href="/billing">{{ __('membership.pay') }}</a>
            @if(! $invoice->payments()->exists())
                <form action="{{ route('memberships.discard', $invoice) }}" method="post">@csrf @method('DELETE')<button class="af-button af-button--ghost" type="submit">{{ __('membership.discard') }}</button></form>
            @endif
        </div>
    @endforeach
    <h2>{{ __('membership.included') }}</h2>
    <div class="af-program-grid">
        @forelse($courses as $course)
            <article class="membership-summary af-card"><h3>{{ \App\Support\PublicSite::text($course, 'title') }}</h3><a class="af-button af-button--secondary" href="/learning">{{ __('membership.open_course') }}</a></article>
        @empty<p>{{ __('membership.empty') }}</p>@endforelse
    </div>
    {{ $courses->links() }}
    @if($history->isNotEmpty())
        <h2>{{ __('membership.history') }}</h2>
        @foreach($history as $item)<p>{{ __('membership.'.$item->plan_key) }} · {{ $item->starts_at->format('Y-m-d') }} — {{ $item->ends_at->format('Y-m-d') }}</p>@endforeach
    @endif
</section>
@endsection
