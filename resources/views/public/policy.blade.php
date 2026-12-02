@extends('layouts.public')
@section('content')
<section class="container section page-reading">
    <h1>{{ $contentPage['title'] ?? $title }}</h1>
    @if(!empty($contentPage['body']))
        <div class="prose" style="white-space: pre-line; line-height: 1.8; margin-top: 1.5rem;">
            {{ $contentPage['body'] }}
        </div>
    @else
        <p class="pending" role="status">{{ __('public.legal_pending') }}</p>
        <p>{{ __('public.policy_body_'.$policy) }}</p>
    @endif
</section>
@endsection
