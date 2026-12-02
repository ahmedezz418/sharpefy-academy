@php
    $catColour = data_get($category ?? null, 'colour') ?: '#E5A444';
    if (!preg_match('/^#[a-fA-F0-9]{6}$/', $catColour)) $catColour = '#E5A444';
    $codeStr = data_get($program, 'code', '');
    $cover = $coverUrl ?? data_get($program, 'cover_url');
    if (!$cover && data_get($program, 'cover_path')) $cover = \App\Support\PublicSite::url('programs/'.data_get($program, 'slug').'/cover');
@endphp
<div class="af-generated-cover {{ $aspect ?? 'aspect-video' }}" style="--cat-c: {{ $catColour }}" aria-hidden="true">
    @if($cover)
        <img src="{{ $cover }}" alt="" loading="lazy" class="af-cover-photo">
    @else
        <svg class="af-cover-lattice" viewBox="0 0 320 200" fill="none" stroke="currentColor" aria-hidden="true" focusable="false">
            @foreach(range(-1, 6) as $x)
                @foreach(range(-1, 4) as $y)
                    <path transform="translate({{ $x * 64 }} {{ $y * 64 }})" d="M0 0h48v16H16v32h16V32h16v32H0V0Zm32 16h32v48H48V48h16M0 0l64 64"/>
                @endforeach
            @endforeach
        </svg>
        <svg class="af-cover-icon" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false"><path d="M32 18c-8-5-16-6-24-3v34c8-3 16-2 24 3 8-5 16-6 24-3V15c-8-3-16-2-24 3Zm0 0v34M15 23c4-1 8 0 11 2m-11 6c4-1 8 0 11 2m12-8c3-2 7-3 11-2m-11 10c3-2 7-3 11-2"/></svg>
        @if($codeStr)<span class="af-cover-code" dir="ltr">{{ $codeStr }}</span>@endif
    @endif
</div>
