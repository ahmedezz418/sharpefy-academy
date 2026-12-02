@extends('layouts.public')
@section('content')
@php
    use App\Support\PublicSite;
    $locale = app()->getLocale();
    $rtl = $locale === 'ar';
    $activeCategories = $categories ?? collect();
    $activeAvailability = $filters['availability'] ?? '';
    $activeSort = $filters['sort'] ?? 'code';
    $activeCatId = (int) ($filters['category_id'] ?? 0);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-8 py-12">
    <!-- Header -->
    <div class="max-w-3xl mb-10">
        <p class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2">
            {{ __('public.programs') }}
        </p>
        <h1 class="text-3xl sm:text-5xl font-black text-white mb-3">
            {{ __('public.all_courses') }}
        </h1>
        <p class="text-gray-300 text-sm sm:text-base leading-relaxed font-light">
            {{ $rtl ? 'استكشف كافة البرامج والمقررات المعتمدة بالسند المتصل عبر مسارات القرآن الكريم واللغة العربية والعلوم الشرعية.' : 'Browse all accredited programs and courses with verified transmission across the Holy Quran, Arabic language, and sacred sciences.' }}
        </p>
    </div>

    @if(isset($errors) && $errors->any())
        <div role="alert" class="p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-xs mb-8 space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Category Filter Chips -->
    @if(isset($categoryTree) && !empty($categoryTree))
        <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-8 scrollbar-none" aria-label="{{ __('public.categories') }}">
            <a href="{{ PublicSite::url('programs') }}"
               class="px-4 py-2 rounded-full text-xs font-bold shrink-0 transition-all {{ !$activeCatId ? 'bg-amber-500 text-black shadow-md' : 'bg-white/5 border border-white/10 text-gray-300 hover:text-white hover:bg-white/10' }}">
                {{ __('public.all_categories') }}
            </a>
            @foreach($categoryTree as $treeNode)
                @php
                    $nodeId = $treeNode['id'] ?? 0;
                    $nodeName = $treeNode['name'][$locale] ?? $treeNode['name']['ar'] ?? '';
                    $isActive = $activeCatId === (int) $nodeId;
                @endphp
                <a href="{{ PublicSite::url('programs') }}?category_id={{ $nodeId }}&availability={{ $activeAvailability }}&sort={{ $activeSort }}"
                   class="px-4 py-2 rounded-full text-xs font-bold shrink-0 transition-all {{ $isActive ? 'bg-amber-500 text-black shadow-md' : 'bg-white/5 border border-white/10 text-gray-300 hover:text-white hover:bg-white/10' }}">
                    {{ $nodeName }}
                </a>
            @endforeach
        </div>
    @endif

    <!-- Comprehensive Filter Bar -->
    <div class="ios-liquid-card p-5 sm:p-6 mb-10 border border-white/10">
        <form method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <!-- Search Query -->
            <div class="lg:col-span-2">
                <label for="filter-q" class="text-xs text-gray-400 block mb-1 font-medium">{{ __('public.search_label') }}</label>
                <input type="search"
                       id="filter-q"
                       name="q"
                       maxlength="100"
                       value="{{ $filters['q'] ?? '' }}"
                       placeholder="{{ __('public.search') }}..."
                       class="w-full bg-[#040e14] border border-white/15 text-white text-xs rounded-xl px-3 py-2.5 focus:ring-1 focus:ring-amber-400 focus:outline-none">
            </div>

            <!-- Category Dropdown -->
            <div>
                <label for="filter-cat" class="text-xs text-gray-400 block mb-1 font-medium">{{ __('public.categories') }}</label>
                <select id="filter-cat"
                        name="category_id"
                        class="w-full bg-[#040e14] border border-white/15 text-white text-xs rounded-xl px-3 py-2.5 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    <option value="">{{ __('public.all_categories') }}</option>
                    @foreach($activeCategories as $c)
                        <option value="{{ $c->id }}" @selected($activeCatId === (int) $c->id)>
                            {{ $c->getTranslation('name', $locale, false) ?: $c->getTranslation('name', 'ar', false) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Availability -->
            <div>
                <label for="filter-availability" class="text-xs text-gray-400 block mb-1 font-medium">{{ __('public.filter_availability') }}</label>
                <select id="filter-availability"
                        name="availability"
                        class="w-full bg-[#040e14] border border-white/15 text-white text-xs rounded-xl px-3 py-2.5 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    <option value="">{{ __('public.filter_all_availabilities') }}</option>
                    <option value="coming_soon" @selected($activeAvailability === 'coming_soon')>{{ __('public.coming_soon') }}</option>
                    <option value="registration_open" @selected($activeAvailability === 'registration_open')>{{ __('state.registration_open') }}</option>
                </select>
            </div>

            <!-- Sort By -->
            <div>
                <label for="filter-sort" class="text-xs text-gray-400 block mb-1 font-medium">{{ __('public.sort_by') }}</label>
                <select id="filter-sort"
                        name="sort"
                        class="w-full bg-[#040e14] border border-white/15 text-white text-xs rounded-xl px-3 py-2.5 focus:ring-1 focus:ring-amber-400 focus:outline-none">
                    <option value="code" @selected($activeSort === 'code')>{{ __('public.sort_code') }}</option>
                    <option value="newest" @selected($activeSort === 'newest')>{{ __('public.sort_newest') }}</option>
                    <option value="title" @selected($activeSort === 'title')>{{ __('public.sort_title') }}</option>
                </select>
            </div>

            <!-- Actions -->
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-amber w-full py-2.5 rounded-xl text-xs font-bold">
                    {{ __('public.search') }}
                </button>
                <a href="{{ PublicSite::url('programs') }}" class="btn-glass-quiet px-3 py-2.5 rounded-xl text-xs font-medium" title="{{ __('public.clear') }}">
                    ✕
                </a>
            </div>
        </form>
    </div>

    <!-- Programs Grid -->
    <div class="mb-12">
        @include('public.cards', ['programs' => $programs ?? []])
    </div>

    <!-- Pagination -->
    @if(isset($programs) && method_exists($programs, 'links'))
        <div class="flex justify-center">
            {{ $programs->links() }}
        </div>
    @endif
</div>
@endsection
