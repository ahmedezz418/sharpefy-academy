@extends('layouts.public')
@section('content')
<section class="container section membership-account">
    <h1>{{ __('membership.manage') }}</h1><p>{{ __('membership.assignment') }}</p>
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    @foreach($courses as $course)
        <form method="post" action="{{ route('memberships.assign', $course) }}" class="membership-summary af-card membership-assignment">
            @csrf @method('PUT')
            <label for="tier-{{ $course->id }}">{{ \App\Support\PublicSite::text($course, 'title') }} <small dir="ltr">{{ $course->code }}</small></label>
            <select id="tier-{{ $course->id }}" name="tier">
                <option value="">{{ __('membership.not_included') }}</option>
                @foreach(config('memberships.plans') as $key => $plan)<option value="{{ $plan['tier'] }}" @selected((int) $course->membership_tier === $plan['tier'])>{{ __('membership.'.$key) }} · €{{ $plan['price_cents'] / 100 }}</option>@endforeach
            </select>
            <button type="submit" class="af-button af-button--primary">{{ __('membership.save') }}</button>
        </form>
    @endforeach
    {{ $courses->links() }}
</section>
@endsection
