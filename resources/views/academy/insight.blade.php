@extends('layouts.public')
@push('styles')<link rel="stylesheet" href="/academy.css?v=20261204">@endpush
@section('content')<div class="container academy-page"><h1>Insight · 20 questions · 12 / 20</h1>@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if($attempt->submitted_at)<p class="academy-number">{{ $attempt->score }} / 20</p><p>{{ $attempt->score>=12?'Sharpmark Insight':__('academy.redo').' · 24h' }}</p><a href="/passport">Sharp Passport →</a>
@else<form method="post" class="academy-form" action="/insight/{{ $attempt->id }}">@csrf @foreach($questions as $question)<fieldset class="academy-card"><legend>{{ $loop->iteration }} · {{ $question['prompt'][app()->getLocale()] }}</legend>@foreach($question['options'][app()->getLocale()] as $i=>$option)<label class="academy-check"><input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $i }}" required>{{ $option }}</label>@endforeach</fieldset>@endforeach<button class="af-button af-button--primary">{{ __('academy.submit') }}</button></form>@endif
</div>@endsection
