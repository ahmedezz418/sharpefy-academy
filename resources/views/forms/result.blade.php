@extends('layouts.plain')
@section('title',__('forms.received'))
@section('content')
<h1>{{ __('forms.received') }} #{{ $submission->id }}</h1>
<p>{{ __('forms.status_'.$submission->status) }}</p>
@if($submission->recommended_program_id)<p>{{ __('forms.recommendation') }}: {{ $submission->program?->title }}</p>@endif
@if($submission->assessment_at)<p>{{ __('forms.assessment') }}: {{ $submission->assessment_at->setTimezone($submission->assessment_timezone ?? 'UTC')->format('Y-m-d H:i') }} ({{ $submission->assessment_timezone }})</p>@endif
@if($submission->coupon_id)<p>{{ __('forms.support_code') }}: {{ $submission->coupon?->code }}</p>@endif
<dl>@foreach($submission->schema_snapshot as $f)@if(array_key_exists($f['key'],$answers))<dt>{{ $f['labels'][app()->getLocale()] ?? $f['labels']['ar'] }}</dt><dd>@if(is_array($answers[$f['key']]))<a href="{{ $answers[$f['key']]['url'] }}">{{ $answers[$f['key']]['name'] }}</a>@else{{ $answers[$f['key']] }}@endif
</dd>@endif
@endforeach
</dl>
@endsection
