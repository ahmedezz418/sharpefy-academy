@extends('layouts.plain')
@section('title', $form->titles[app()->getLocale()] ?? $form->titles['ar'])
@section('content')
@include('forms.fields')
@endsection
