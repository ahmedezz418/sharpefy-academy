@extends('layouts.public')
@push('styles')<link rel="stylesheet" href="/academy.css?v=20261204">@endpush
@section('content')
@php($loc=app()->getLocale())
<div class="academy-banner"><a href="/{{ $loc }}/founders">{{ __('academy.founders') }} · @if(!$launch->isOpen()){{ __('academy.days',['days'=>$days]) }} · @endif{{ __('academy.remaining',['seats'=>$remaining]) }}</a></div>
<div class="container academy-page">
@if(session('status'))<p class="academy-alert" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<p class="academy-alert" role="alert">{{ $errors->first() }}</p>@endif
@if($page==='home')
    <div class="academy-hero">
        <div><p class="af-kicker" lang="en" dir="ltr">{{ __('academy.brand_promise') }}</p><p>{{ __('academy.eyebrow') }}</p><h1>{{ __('academy.home_title') }}</h1><p class="lead">{{ __('academy.home_intro') }}</p><div class="academy-actions"><a class="af-button af-button--primary" href="/{{ $loc }}/mini-briefs">{{ __('academy.cta') }}</a><a class="af-button af-button--secondary" href="/{{ $loc }}/hubs">{{ __('academy.explore') }}</a></div><p class="academy-meta">{{ __('academy.free') }}</p></div>
        <article class="academy-card"><span class="academy-badge">Brief n°001 · {{ __('academy.fictional') }}</span><h2>Nora · {{ $loc==='fr'?'Fleuriste':'Florist' }}</h2><p>{{ config('mini-briefs.dai.mission.'.$loc) }}</p><p><strong>{{ __('academy.deliverable') }}</strong><br>{{ config('mini-briefs.dai.deliverable.'.$loc) }}</p><p class="academy-meta">Orion · {{ $loc==='fr'?'Agent IA':'AI agent' }} · 48h</p><a href="/{{ $loc }}/mini-briefs">{{ __('academy.cta') }} →</a></article>
    </div>
    <section><h2>{{ __('academy.agency_title') }}</h2><p class="lead">{{ __('academy.agency_body') }}</p></section>
    <section><h2>{{ __('academy.explore') }}</h2><div class="academy-grid">@foreach($hubs->whereIn('slug',['dai','mkt','dsn','web']) as $hub)<article class="academy-card"><h3>{{ $hub->name }}</h3><p>{{ config('academy.agents.'.$hub->slug) }} · {{ $loc==='fr'?'Agent IA':'AI agent' }}</p><a href="/{{ $loc }}/hubs#{{ $hub->slug }}">{{ __('academy.explore') }} →</a></article>@endforeach</div></section>
    <section><h2>{{ __('academy.method_title') }}</h2><p>{{ __('academy.method_body') }}</p><a href="/{{ $loc }}/method">{{ __('academy.method') }} →</a></section>
    <section><h2>{{ __('academy.types_title') }}</h2><p>{{ __('academy.types_body') }}</p><p>{{ implode(' · ',__('academy.levels')) }}</p></section>
    @include('academy.founders')
    <section><h2>{{ __('academy.team_title') }}</h2><p>{{ __('academy.team_body') }}</p><a href="/{{ $loc }}/team">{{ __('academy.team') }} →</a></section>
    @include('academy.counters')
    <section><h2>{{ __('academy.organizations') }}</h2><p>{{ __('academy.organization_note') }}</p><a href="/{{ $loc }}/pricing#organizations">{{ __('academy.pricing') }} →</a></section>
    <section><h2>{{ __('academy.brief_title') }}</h2><p>{{ __('academy.brief_intro') }}</p><a class="af-button af-button--primary" href="/{{ $loc }}/mini-briefs">{{ __('academy.cta') }}</a><p>{{ __('academy.brand_tagline') }}</p></section>
@elseif($page==='hubs')
    <h1>{{ __('academy.explore') }}</h1><p>{{ __('academy.home_intro') }}</p>
    @foreach($hubs as $hub)<section id="{{ $hub->slug }}"><h2>{{ $hub->name }}</h2>
        @if(isset(config('academy.agents')[$hub->slug]))<p>{{ config('academy.agents.'.$hub->slug) }} · {{ $loc==='fr'?'Agent IA':'AI agent' }}</p>@else<p>{{ __('academy.soon') }}</p>@endif
        <div class="academy-grid">@foreach($programs->where('department_id',$hub->id) as $program)
            <article class="academy-card"><code>{{ $program->code }}</code><h3>{{ $program->title }}</h3><p>{{ $loc === 'fr' ? (['Insight'=>'Découverte','Skill'=>'Compétence','Career'=>'Carrière'][$program->programme_type] ?? $program->programme_type) : $program->programme_type }} · {{ __('academy.levels')[array_search($program->level,['F','P','E','X'])] }} · {{ $program->weeks }} {{ __('academy.sprints') }} · {{ __('academy.self_paced') }}</p><p><strong>{{ number_format($program->price_cents/100,0) }} €</strong></p>
                @if($launch->programmeOpen($program))@auth<form method="post" action="/academy/purchase/{{ $program->code }}">@csrf<button class="af-button af-button--primary">{{ __('academy.start') }} · {{ number_format($program->price_cents/100,0) }} €</button></form>@else<a href="/login" class="af-button af-button--primary">{{ __('academy.start') }}</a>@endauth <a href="/memberships">Pass →</a>
                @elseif($program->opening_at && now()->lt($program->opening_at))<p class="academy-badge">{{ __('academy.scheduled',['date'=>$program->opening_at->format('d/m/Y')]) }}</p><p><a href="/{{ $loc }}/mini-briefs?hub={{ $hub->slug }}">{{ __('academy.cta') }} →</a></p>
                @else<p class="academy-badge">{{ __('academy.soon') }}</p>@endif
            </article>
        @endforeach</div>
    </section>@endforeach
    <section><h2>{{ __('academy.career') }}</h2><div class="academy-grid">@foreach($paths as $path)<article class="academy-card"><code>{{ $path->code }}</code><h3>{{ $path->name }}</h3><p>{{ __('academy.levels')[array_search($path->start_level,['F','P','E','X'])] }} → {{ __('academy.levels')[array_search($path->end_level,['F','P','E','X'])] }}</p>@if($path->priceCents()!==null)<p>{{ number_format($path->priceCents()/100,2) }} € · -20%</p><ul>@foreach($path->programs()->get() as $included)<li>{{ $included->title }}</li>@endforeach</ul>@endif<p>{{ __('academy.soon') }}</p></article>@endforeach</div></section>
@elseif($page==='mini-briefs')
    <h1>{{ __('academy.brief_title') }}</h1><p class="lead">{{ __('academy.brief_intro') }}</p><p>{{ __('academy.parent_note') }}</p>
    <form class="academy-form academy-card" method="post" action="/{{ $loc }}/mini-briefs">@csrf
        <label>{{ __('academy.hub') }}<select name="hub" required>@foreach(config('mini-briefs') as $key=>$definition)<option value="{{ $key }}" @selected(old('hub',request('hub'))===$key)>{{ strtoupper($key) }} · {{ $definition['title'][$loc] }}</option>@endforeach</select></label>
        <label>{{ __('academy.first_name') }}<input name="first_name" maxlength="100" value="{{ old('first_name') }}" autocomplete="given-name" required></label>
        <label>{{ __('academy.email') }}<input type="email" name="email" maxlength="255" value="{{ old('email') }}" autocomplete="email" required></label>
        <label class="academy-check"><input type="checkbox" name="adult_or_parent" value="1" required>{{ __('academy.adult') }}</label>
        <label class="academy-check"><input type="checkbox" name="consent" value="1" required>{{ __('academy.consent') }}</label>
        <input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
        <button class="af-button af-button--primary">{{ __('academy.cta') }}</button>
    </form>
@elseif($page==='founders')
    <h1>{{ __('academy.founder_title') }}</h1>@include('academy.founders')
@elseif($page==='truth')
    <h1>{{ __('academy.truth_title') }}</h1><p>{{ __('academy.truth_intro') }}</p>@include('academy.counters')<p>{{ __('academy.commitments') }}</p><h2>{{ __('academy.journal') }}</h2>@foreach($journal as $entry)<p><time>{{ \Carbon\Carbon::parse($entry->publish_at)->format('d/m/Y') }}</time> · {{ json_decode($entry->title,true)[$loc] ?? '' }}</p>@endforeach
@elseif($page==='team')
    <h1>{{ __('academy.team_title') }}</h1><p>{{ __('academy.team_body') }}</p><div class="academy-grid"><article class="academy-card"><h2>Sharp Core · {{ $loc==='fr'?'Agent IA':'AI agent' }}</h2><p>{{ $loc==='fr'?'Coordonne tous les agents et veille à la cohérence de la plateforme.':'Coordinates every agent and keeps the platform consistent.' }}</p></article>@foreach(config('academy.agents') as $hub=>$agent)<article class="academy-card"><span class="academy-badge">{{ $loc==='fr'?'Agent IA':'AI agent' }}</span><h2>{{ $agent }}</h2><p>{{ strtoupper($hub) }}</p></article>@endforeach</div><h2>{{ __('academy.humans') }}</h2><p>{{ __('academy.founder_name') }}</p>
@elseif($page==='pricing')
    <h1>{{ __('academy.price_title') }}</h1><p>{{ __('academy.pass_note') }}</p>
    <div class="academy-scroll"><table><thead><tr><th>{{ __('academy.levels')[0] }} → {{ __('academy.levels')[3] }}</th><th>{{ __('academy.self_paced') }}</th><th>{{ __('academy.live') }}</th></tr></thead><tbody>@foreach([29,49,79,99] as $i=>$price)<tr><td>{{ __('academy.levels')[$i] }}</td><td>{{ $price }} €</td><td>{{ __('academy.soon') }}</td></tr>@endforeach</tbody></table></div>
    @include('public.partials.membership-pricing')<p>{{ __('academy.sharpview_option') }} · {{ __('academy.pro_benefit') }}</p>
    @include('academy.organizations')
@elseif($page==='method')
    <h1>{{ __('academy.method_title') }}</h1><p class="lead">{{ __('academy.method_body') }}</p><h2>{{ __('academy.types_title') }}</h2><p>{{ __('academy.types_body') }}</p><p>{{ implode(' · ',__('academy.levels')) }}</p><p>{{ __('academy.retained') }}</p>
@elseif($page==='about')
    <h1>{{ __('academy.about_title') }}</h1><p class="lead">{{ __('academy.about_body') }}</p><p>{{ __('academy.legal') }} {{ config('academy.company_number') ?: __('academy.terms_pending') }} · {{ config('academy.registered_address') ?: __('academy.terms_pending') }}</p>
@elseif($page==='contact')
    <h1>{{ __('academy.contact') }}</h1><p>{{ __('academy.contact_intro') }}</p><p>{{ config('academy.contact_email') ?: __('academy.terms_pending') }}</p>
    <form method="post" class="academy-form" action="/{{ $loc }}/contact">@csrf<label>{{ __('academy.first_name') }}<input name="first_name" required maxlength="100"></label><label>{{ __('academy.email') }}<input name="email" type="email" required></label><label>{{ $loc === 'fr' ? 'Sujet' : 'Topic' }}<select name="topic"><option value="learning">{{ __('academy.programme') }}</option><option value="organizations">{{ __('academy.organizations') }}</option><option value="juniors">Juniors / parents</option><option value="other">{{ $loc==='fr'?'Autre':'Other' }}</option></select></label><label>Message<textarea name="message" required maxlength="10000"></textarea></label><label class="academy-check"><input type="checkbox" name="consent" value="1" required>{{ __('academy.contact_consent') }}</label><input hidden name="website" tabindex="-1" autocomplete="off"><button class="af-button af-button--primary">{{ __('academy.submit') }}</button></form>
@elseif($page==='faq')
    <h1>{{ __('academy.faq_title') }}</h1>@foreach(__('academy.faq') as [$question,$answer])<details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>@endforeach
@endif
</div>
@endsection
