@extends('layouts.public')
@section('content')
@php
    use App\Models\Category;
    use App\Models\InstructorProfile;
    use App\Services\PublicDiscoveryData;
    use App\Support\PublicSite;

    $locale = app()->getLocale();
    $rtl = $locale === 'ar';
    $discovery = app(PublicDiscoveryData::class);
@endphp

@if($page === 'home')
    @include('public.partials.home')

@elseif($page === 'teachers')
<section class="max-w-7xl mx-auto px-4 sm:px-8 py-12">
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2">{{ __('public.teachers') }}</p>
        <h1 class="text-3xl sm:text-5xl font-black text-white mb-3">{{ __('public.teachers') }}</h1>
        <p class="text-gray-300 text-sm sm:text-base max-w-2xl font-light">{{ $bodyText('teachers_body') === __('public.copy_pending') ? __('public.description') : $bodyText('teachers_body') }}</p>
    </div>
    @include('public.partials.instructor-finder')
</section>

@else
<section class="max-w-4xl mx-auto px-4 sm:px-8 py-16">
    <div class="ios-liquid-card p-8 sm:p-12">
        <p class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2">{{ __('public.'.$page) }}</p>
        @if(!empty($contentPage) && !empty($contentPage['body']))
            <h1 class="text-2xl sm:text-4xl font-extrabold text-white mb-6">{{ $contentPage['title'] ?? __('public.'.$page) }}</h1>
            <div class="prose prose-invert max-w-none text-gray-200 leading-relaxed font-light whitespace-pre-line text-sm sm:text-base">
                {{ $contentPage['body'] }}
            </div>
        @elseif(in_array($page, ['about', 'methodology', 'children']))
            @php($stem = $page === 'methodology' ? 'approach' : $page)
            @php($copyMissing = $bodyText($stem.'_body') === __('public.copy_pending'))
            <h1 class="text-2xl sm:text-4xl font-extrabold text-white mb-6">{{ $copyMissing ? __('public.'.$page) : $bodyText($stem.'_title') }}</h1>
            <p class="text-gray-200 text-sm sm:text-base leading-relaxed font-light mb-6">{{ $bodyText($stem.'_body') }}</p>
            @if(! $copyMissing && in_array($page, ['about', 'methodology', 'children']))
                <p class="text-gray-300 text-sm leading-relaxed mb-6">{{ $bodyText($stem.'_extra') }}</p>
            @endif
            @if($page === 'about' && ! $copyMissing)
                <p class="text-gray-300 text-sm leading-relaxed mb-6">{{ $bodyText('about_end') }}</p>
            @endif
            <div class="pt-6 border-t border-white/10">
                <a class="btn-amber px-6 py-3 rounded-full text-sm font-bold" href="{{ PublicSite::url($page === 'children' ? 'placement' : 'programs') }}">
                    {{ __('public.'.($page === 'children' ? 'children_action' : 'browse')) }}
                </a>
            </div>
        @elseif($page === 'faq')
            <h1 class="text-2xl sm:text-4xl font-extrabold text-white mb-8">{{ __('public.faq') }}</h1>
            @if($bodyText('faq_q0') === __('public.copy_pending'))
                <p class="text-amber-300 text-sm">{{ __('public.copy_pending') }}</p>
            @else
                <div class="space-y-4">
                    @for($i = 0; $i < 13; $i++)
                        <details class="group bg-white/5 border border-white/10 rounded-2xl p-5 open:bg-white/10 transition-all">
                            <summary class="font-bold text-white text-sm sm:text-base cursor-pointer list-none flex items-center justify-between">
                                <span>{{ $bodyText('faq_q'.$i) }}</span>
                                <span class="text-amber-400 group-open:rotate-180 transition-transform">▼</span>
                            </summary>
                            <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-light mt-4 pt-3 border-t border-white/10">{{ $bodyText('faq_a'.$i) }}</p>
                        </details>
                    @endfor
                </div>
            @endif
        @elseif(in_array($page, ['contact', 'placement']))
            <h1 class="text-2xl sm:text-4xl font-extrabold text-white mb-6">{{ ($page === 'contact' && $bodyText('contact_title') !== __('public.copy_pending')) ? $bodyText('contact_title') : __('public.'.$page) }}</h1>
            @if($formLocked)
                <p class="text-gray-300 text-sm mb-4">{{ __('public.adult_login') }}</p>
                <a class="btn-amber px-6 py-3 rounded-full text-sm font-bold" href="/login?lang={{ app()->getLocale() }}">{{ __('public.login') }}</a>
            @elseif($form)
                @include('forms.fields', ['embedded' => true, 'formAction' => '/'.app()->getLocale().'/forms/'.$form->slug])
            @else
                <p class="text-amber-300 text-sm">{{ __('public.form_pending') }}</p>
            @endif
        @endif
    </div>
</section>
@endif
@endsection
