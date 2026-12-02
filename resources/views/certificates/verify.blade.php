@extends('layouts.plain')
@section('title',__('certificates.verify'))
@section('content')
<h1>{{ __('certificates.verify') }}</h1>
<p dir="ltr">{{ $record['code'] }}</p>
<p>{{ __('certificates.'.$record['kind']) }}</p>
<p>{{ __('certificates.issued') }}: {{ $record['issued_at']->format('Y-m-d') }}</p>
<p>{{ __('certificates.'.($record['revoked_at']?'revoked':'valid')) }}</p>
@endsection
