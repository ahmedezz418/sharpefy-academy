@extends('layouts.public')
@push('styles')<link rel="stylesheet" href="/academy.css?v=20261206">@endpush
@section('content')
@php($loc = app()->getLocale() === 'fr' ? 'fr' : 'en')
<section class="container academy-page">
    <p class="af-kicker">SHARPEFY LTD</p>
    <h1>{{ __('public.verify') }}</h1>
    <p class="lead">{{ $loc === 'fr' ? 'Vérifier un certificat ou un Sharpmark. Saisissez le code inscrit sur le document.' : 'Verify a certificate or a Sharpmark. Enter the code printed on the document.' }}</p>

    <form method="get" action="{{ \App\Support\PublicSite::url('verify') }}" class="academy-form academy-card" style="margin-block:1.5rem;">
        <label for="code">{{ __('public.verify_code') }}
            <input id="code" name="code" pattern="[A-Z0-9]{32}" minlength="32" maxlength="32" required value="{{ is_string(old('code', $code)) ? old('code', $code) : '' }}" dir="ltr" autocomplete="off" placeholder="32-character code">
        </label>
        <button class="af-button af-button--primary" type="submit">{{ __('public.verify_action') }}</button>
    </form>

    @if($errors->any())
        <div class="academy-alert" role="alert">@foreach($errors->all() as $error)<p style="margin:0;">{{ $error }}</p>@endforeach</div>
    @endif

    @if($record)
        @php
            $studentName = $record->student_display_name ?: ($record->student?->name ?? '—');
            $progTitle = $record->program_display_name ?: ($record->program?->title ?? '—');
            $progLevel = $record->program?->level ?? 'F';
            $issuedDate = $record->issued_at->format('d/m/Y');
        @endphp
        <article class="academy-card" style="border-color:rgba(0,245,212,.45);">
            <span class="academy-badge">{{ __('certificates.'.($record->revoked_at ? 'revoked' : 'valid')) }}</span>
            @if(!$record->revoked_at)
                <p style="margin-top:1rem;color:var(--ink);font-size:1.05rem;">
                    @if($loc === 'fr')
                        Ce certificat a été délivré par <strong>SHARPEFY LTD</strong> à <strong>{{ $studentName }}</strong> le {{ $issuedDate }} pour <strong>{{ $progTitle }}</strong> (niveau {{ $progLevel }}).
                    @else
                        This certificate was issued by <strong>SHARPEFY LTD</strong> to <strong>{{ $studentName }}</strong> on {{ $issuedDate }} for <strong>{{ $progTitle }}</strong> ({{ $progLevel }} level).
                    @endif
                </p>
            @endif
            <dl class="academy-grid" style="margin-top:1rem;">
                <div><dt class="academy-meta">{{ __('public.verify_code') }}</dt><dd><bdi>{{ $record->code }}</bdi></dd></div>
                <div><dt class="academy-meta">{{ __('public.document_kind') }}</dt><dd>{{ __('certificates.'.$record->kind) }}</dd></div>
                <div><dt class="academy-meta">{{ __('certificates.issued') }}</dt><dd>{{ $issuedDate }}</dd></div>
            </dl>
        </article>
    @elseif($code)
        <p class="academy-alert" role="status">
            {{ $loc === 'fr' ? 'Aucun certificat ne correspond à ce code. Vérifiez la saisie ou contactez-nous.' : 'No certificate matches this code. Check the code or contact us.' }}
        </p>
    @endif
</section>
@endsection
