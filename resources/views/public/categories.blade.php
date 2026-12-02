@extends('layouts.public')
@section('content')
@php
    use App\Support\PublicSite;
    $locale = app()->getLocale();
    $rtl = $locale === 'ar';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-8 py-12">
    <!-- Header -->
    <div class="max-w-3xl mb-12">
        <p class="text-xs font-bold uppercase tracking-widest text-amber-400 mb-2">
            {{ __('public.categories') }}
        </p>
        <h1 class="text-3xl sm:text-5xl font-black text-white mb-4">
            {{ __('public.categories_title') }}
        </h1>
        <p class="text-gray-300 text-sm sm:text-base leading-relaxed font-light">
            {{ $bodyText('categories_lead') }}
        </p>
    </div>

    <!-- Categories List / Tree -->
    <div class="space-y-16">
        @forelse($categories as $catNode)
            @php
                $catSlug = $catNode['slug'] ?? '';
                $catName = $catNode['name'][$locale] ?? __('public.copy_pending');
                $catColour = $catNode['colour'] ?? '#d9a426';
                $catCount = $catNode['programs_count'] ?? count($catNode['courses'] ?? []);
                $catUrl = $catNode['url'] ?? PublicSite::url('categories/'.$catSlug);
                $courses = $catNode['courses'] ?? [];
                $children = $catNode['children'] ?? [];
            @endphp
            <section class="af-category-section ios-liquid-card p-6 sm:p-10 border border-white/10 relative overflow-hidden" id="category-{{ $catSlug }}" data-af-slider>
                <!-- Category Heading Row -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-white/10 mb-8">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center font-black text-2xl shrink-0 shadow-inner"
                             style="background-color: {{ $catColour }}25; color: {{ $catColour }}; border: 1px solid {{ $catColour }}40;">
                            ✦
                        </div>
                        <div>
                            <div class="flex items-center gap-3 mb-1">
                                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">
                                    <a href="{{ $catUrl }}" class="hover:text-amber-300 transition-colors">{{ $catName }}</a>
                                </h2>
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-white/10 text-gray-300 font-medium">
                                    {{ $catCount }} {{ __('public.programs') }}
                                </span>
                            </div>
                            
                            <!-- Subcategories Chips -->
                            @if(!empty($children))
                                <div class="flex flex-wrap items-center gap-2 mt-3">
                                    <span class="text-xs text-gray-400">{{ __('public.subcategories') }}:</span>
                                    @foreach($children as $sub)
                                        <a href="{{ $sub['url'] ?? PublicSite::url('categories/'.$sub['slug']) }}"
                                           class="text-xs px-3 py-1 rounded-lg bg-white/5 hover:bg-amber-500/20 hover:text-amber-300 border border-white/10 text-gray-300 transition-all">
                                            {{ $sub['name'][$locale] ?? __('public.copy_pending') }}
                                            <span class="text-amber-400/80 text-[10px]">({{ $sub['programs_count'] ?? 0 }})</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Direct Track Button -->
                    <a href="{{ $catUrl }}" class="btn-amber px-6 py-3 rounded-full text-xs font-bold shrink-0 self-start md:self-auto gap-2">
                        <span>{{ __('public.explore_track') }}</span>
                        <span aria-hidden="true">{{ $rtl ? '←' : '→' }}</span>
                    </a>
                </div>

                <!-- Preview Courses Grid (Up to 4 courses) -->
                @if(!empty($courses))
                    <div class="mb-6">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-400 mb-4">
                            {{ __('public.courses_in_category') }}
                        </h3>
                        <div class="af-slider-frame">
                            @include('public.partials.slider-controls')
                            @include('public.cards', ['programs' => $courses, 'slider' => true])
                        </div>
                    </div>
                @else
                    <p class="text-xs text-gray-400 py-4">{{ __('public.no_courses_in_category') }}</p>
                @endif

                <div class="pt-4 border-t border-white/10 text-end">
                    <a href="{{ $catUrl }}" class="text-xs font-bold text-amber-400 hover:text-amber-300 inline-flex items-center gap-1.5 transition-all">
                        <span>{{ __('public.view_all_in_category') }}</span>
                        <span aria-hidden="true">{{ $rtl ? '←' : '→' }}</span>
                    </a>
                </div>
            </section>
        @empty
            <div class="ios-liquid-card p-12 text-center">
                <p class="text-gray-400">{{ __('public.no_programs') }}</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
