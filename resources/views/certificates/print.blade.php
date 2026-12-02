@extends('layouts.plain')
@section('title',__('certificates.'.$certificate->kind))
@section('content')
<h1>{{ __('certificates.'.$certificate->kind) }}</h1>
<p>{{ $certificate->student_display_name ?: $certificate->student->name }}</p><p>{{ $certificate->program_display_name ?: $certificate->program->title }}</p>
<p style="white-space:pre-wrap">{{ $certificate->details }}</p>
<p>{{ __('certificates.issued') }}: {{ $certificate->issued_at->format('Y-m-d') }}</p>
<p dir="ltr">{{ $certificate->code }}</p>
@if($certificate->revoked_at)<p>{{ __('certificates.revoked') }}</p>@endif
<p><a href="/verify/{{ $certificate->code }}">{{ __('certificates.verify') }}</a></p>
<div class="actions"><button onclick="window.print()">{{ __('certificates.print') }}</button></div>
@if(! $certificate->revoked_at)<p><a href="{{ route('certificates.download', $certificate) }}">{{ __('certificates.download_pdf') }}</a></p>@endif
@endsection
