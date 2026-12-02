@extends('layouts.public')
@section('content')
@php
    use App\Support\PublicSite;
    $locale = app()->getLocale();
    $rtl = $locale === 'ar';
    $cat = $category ?? null;
    $catName = $cat ? PublicSite::text($cat, 'name') : $title;
    $catDesc = $cat ? PublicSite::text($cat, 'description') : $description;
    $catColour = $cat?->colour ?? '#d9a426';
    $subcats = $subcategories ?? [];
    $activeAvailability = $filters['availability'] ?? '';
    $activeSort = $filters['sort'] ?? 'code';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-8 py-12">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-gray-400 mb-6">
        <a href="{{ PublicSite::url('categories') }}" class="hover:text-amber-300 transition-colors">
            {{ __('public.categories') }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ $catName }}</span>
    </div>

    <!-- Category Header Hero -->
    <div class="ios-liquid-card p-8 sm:p-12 mb-12 relative overflow-hidden border border-white/10"
         style="background: radial-gradient(circle at 95% 10%, {{ $catColour }}20 0%, transparent 60%), var(--surface-card);">
        
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold mb-4 shadow-sm"
                  style="background-color: {{ $catColour }}25; color: {{ $catColour }}; border: 1px solid {{ $catColour }}45;">
                ✦ {{ __('public.categories') }}
            </span>
            <h1 class="text-3xl sm:text-5xl font-black text-white mb-4">
                {{ $catName }}
            </h1>
            @if($catDesc)
                <p class="text-gray-300 text-sm sm:text-base leading-relaxed font-light mb-6">
                    {{ $catDesc }}
                </p>
            @endif

            <!-- Subcategories Chips -->
            @if(!empty($subcats))
                <div class="pt-4 border-t border-white/10">
                    <span class="text-xs text-gray-400 block mb-2 font-medium">{{ __('public.subcategories') }}:</span>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach($subcats as $sc)
                            <a href="{{ PublicSite::url('categories/'.$sc['slug']) }}"
                               class="text-xs px-3.5 py-1.5 rounded-lg bg-white/5 hover:bg-amber-500/20 hover:text-amber-300 border border-white/10 text-gray-200 transition-all">
                                {{ $sc['name'][$locale] ?? $sc['name']['ar'] ?? '' }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 mb-8 pb-4 border-b border-white/10">
        <h2 class="text-xl sm:text-2xl font-extrabold text-white">
            {{ __('public.courses_in_category') }}
            <span class="text-sm font-normal text-gray-400">({{ $programs->total() ?? 0 }})</span>
        </h2>

        <!-- Filter Form -->
        <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-3">
            <!-- Availability filter -->
            <select name="availability"
                    onchange="this.form.submit()"
                    class="bg-[#040e14] border border-white/15 text-gray-200 text-xs rounded-xl px-3 py-2 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                <option value="">{{ __('public.filter_all_availabilities') }}</option>
                <option value="coming_soon" @selected($activeAvailability === 'coming_soon')>{{ __('public.coming_soon') }}</option>
                <option value="registration_open" @selected($activeAvailability === 'registration_open')>{{ __('state.registration_open') }}</option>
            </select>

            <!-- Sort option -->
            <select name="sort"
                    onchange="this.form.submit()"
                    class="bg-[#040e14] border border-white/15 text-gray-200 text-xs rounded-xl px-3 py-2 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                <option value="code" @selected($activeSort === 'code')>{{ __('public.sort_code') }}</option>
                <option value="newest" @selected($activeSort === 'newest')>{{ __('public.sort_newest') }}</option>
                <option value="title" @selected($activeSort === 'title')>{{ __('public.sort_title') }}</option>
            </select>
        </form>
    </div>

    <!-- Programs Grid -->
    @include('public.cards', ['programs' => $programs ?? []])

    <!-- Pagination -->
    @if(isset($programs) && method_exists($programs, 'links'))
        <div class="mt-12 flex justify-center">
            {{ $programs->links() }}
        </div>
    @endif
</div>
@endsection
