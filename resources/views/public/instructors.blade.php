@extends('layouts.public')
@section('content')
@php
    $loc = in_array(app()->getLocale(), ['en', 'fr'], true) ? app()->getLocale() : 'fr';
@endphp
<section class="section">
    <div class="container">
        <div class="polish-intro">
            <p class="af-kicker">SHARPEFY Academy · {{ $loc === 'fr' ? 'Équipe' : 'Team' }}</p>
            <h1>{{ $loc === 'fr' ? 'L’équipe humaine & les Agents IA' : 'The Human Team & AI Agents' }}</h1>
            <p class="lead">
                {{ $loc === 'fr'
                    ? 'Chez SHARPEFY Academy, chaque programme et chaque retour est supervisé par notre équipe pédagogique humaine, appuyée par nos Agents IA spécialisés par Pôle.'
                    : 'At SHARPEFY Academy, every program and every learner review is overseen by our human pedagogical team, supported by specialized Pôle AI Agents.' }}
            </p>
        </div>
    </div>
</section>
@include('public.partials.sharpefy-agents')
@endsection
