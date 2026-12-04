@extends('layouts.public')
@push('styles')<link rel="stylesheet" href="/academy.css?v=20261204">@endpush
@section('content')<div class="container academy-page">@php($loc=app()->getLocale())
<h1>{{ $definition['title'][$loc] }}</h1><p class="academy-badge">{{ $definition['client'] }} · {{ __('academy.fictional') }}</p><p class="lead">{{ $definition['mission'][$loc] }}</p><p><strong>{{ __('academy.deliverable') }}</strong>: {{ $definition['deliverable'][$loc] }}</p><p>{{ $definition['agent'] }} · {{ $loc==='fr'?'Agent IA':'AI agent' }} · 48h</p>
<p class="academy-alert">{{ __('academy.private_link') }}</p>@if(!config('academy.mail_ready'))<p>{{ __('academy.mail_pending') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if(!$brief->submitted_at)<form method="post" action="{{ request()->fullUrl() }}" enctype="multipart/form-data" class="academy-form">@csrf<label>{{ __('academy.submission') }}<textarea name="submission" maxlength="10000" required>{{ old('submission') }}</textarea></label><label>{{ __('academy.image') }}<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><button class="af-button af-button--primary">{{ __('academy.submit') }}</button></form>
@else<p>{{ __('academy.received') }}</p><div class="academy-card academy-review">{{ $brief->submission }}</div>@if($brief->review?->status==='approved_sent')<h2>{{ __('academy.feedback') }}</h2><div class="academy-card academy-review">{{ $brief->review->final_reply }}</div><p>{{ __('academy.feedback_end') }}</p><a href="/{{ $loc }}/founders">{{ __('academy.founder_claim') }} →</a>@else<p>{{ __('academy.waiting') }}</p>@endif @endif
</div>@endsection
