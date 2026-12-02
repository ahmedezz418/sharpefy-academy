@extends('layouts.public')
@section('content')
@include('public.partials.membership-pricing')
<details class="container membership-live-plans">
    <summary>{{ __('membership.course_plans') }}</summary>
    <p>{{ __('membership.course_plans_desc') }}</p>
    @forelse($programs as $program)
        <section class="pricing-program"><h2><a href="{{ \App\Support\PublicSite::url('programs/'.$program->slug) }}">{{ \App\Support\PublicSite::text($program, 'title') }}</a></h2>@include('public.plans', ['plans' => $program->plans])</section>
    @empty<p class="pending">{{ __('public.prices_pending') }}</p>@endforelse
    {{ $programs->links() }}
    <a class="text-link" href="{{ \App\Support\PublicSite::url('contact') }}">{{ __('public.contact') }}</a>
</details>
@endsection
