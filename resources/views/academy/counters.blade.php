<section>
    <h2>{{ __('academy.truth_title') }}</h2>
    <div class="academy-grid">
        @foreach($counters as $key => $value)
            <article class="academy-card">
                <p class="academy-number">
                    @if($key === 'founders')
                        {{ $value }}/100
                    @elseif($key === 'hubs')
                        {{ $value }}/11
                    @else
                        {{ $value }}
                    @endif
                </p>
                <h3>{{ __('academy.counter_'.$key) }}</h3>
            </article>
        @endforeach
    </div>
    <p class="academy-meta">{{ __('academy.updated') }} : {{ now('Europe/London')->format('d/m/Y H:i') }} (Europe/London)</p>
</section>
