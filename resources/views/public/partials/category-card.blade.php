<article class="af-card af-category-card af-slider-card">
                    <div class="af-category-card__top"><span class="af-category-emblem" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M16 7C11 4 6 5 3 6v19c5-2 9-1 13 2 4-3 8-4 13-2V6c-3-1-8-2-13 1Zm0 0v20M7 11c2-.4 4 0 6 1m-6 5c2-.4 4 0 6 1m6-6c2-1 4-1.4 6-1m-6 7c2-1 4-1.4 6-1"/></svg></span><span class="af-category-card__number" aria-hidden="true">{{ str_pad($cardIndex ?? 1, 2, '0', STR_PAD_LEFT) }}</span></div>
                    <span class="af-chip">{{ $category['programs_count'] }} {{ __('public.programs') }}</span>
                    <h3><a href="{{ $category['url'] }}">{{ ($category['name'][$locale] ?? null) ?: __('public.copy_pending') }}</a></h3>
                    @if(!empty($category['children']))
                        <div class="af-chips">@foreach($category['children'] as $child)<span class="af-chip">{{ ($child['name'][$locale] ?? null) ?: __('public.copy_pending') }}</span>@endforeach</div>
                    @endif
                    <a class="af-button af-button--secondary" href="{{ $category['url'] }}"><span>{{ __('public.explore_track') }}</span><span class="af-card-arrow" aria-hidden="true">→</span></a>
                </article>
