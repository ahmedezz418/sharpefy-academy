@extends('layouts.public')
@push('styles')<link rel="stylesheet" href="/academy.css?v=20261204">@endpush
@section('content')<div class="container academy-page"><h1>{{ $program->title }}</h1><p>{{ $program->programme_type }} · {{ $program->weeks }} Sprints</p><p>{{ number_format($program->price_cents/100,2) }} €</p>@auth<form method="post" action="/academy/purchase/{{ $program->code }}">@csrf<button class="af-button af-button--primary">{{ __('academy.start') }}</button></form>@else<a class="af-button af-button--primary" href="/login">{{ __('public.login') }}</a>@endauth</div>@endsection
