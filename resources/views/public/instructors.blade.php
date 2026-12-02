@extends('layouts.public')
@section('content')
<section class="hero">
    <div class="container">
        <p class="eyebrow">{{ __('public.brand') }}</p>
        <h1>{{ __('public.teachers') }}</h1>
        <p class="lead">{{ $bodyText('teachers_lead') }}</p>
    </div>
</section>
<section class="section">
    <div class="container">
        @include('public.partials.instructor-finder')
    </div>
</section>
@endsection

