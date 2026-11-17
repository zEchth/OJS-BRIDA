@props(['tone' => 'dark', 'size' => 'md', 'markOnly' => false])

@php
    $title = $tone === 'light' ? 'text-white' : 'text-ink';
    $sub   = $tone === 'light' ? 'text-white/80' : 'text-ink/80';
    $mark  = $size === 'lg' ? 'h-14 w-14' : 'h-10 w-10';

    $logoFile = collect(['logo.svg', 'logo.png'])
        ->first(fn ($f) => file_exists(public_path('images/'.$f)));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    @if ($logoFile)
        <img src="{{ asset('images/'.$logoFile) }}" alt="Logo OJS BRIDA" class="{{ $mark }} shrink-0 object-contain">
    @else
        <svg class="{{ $mark }} shrink-0" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="32" cy="32" r="30" fill="#e63b2e"/>
            <path d="M32 14l3.6 10.4L46 28l-10.4 3.6L32 42l-3.6-10.4L18 28l10.4-3.6z" fill="#ffffff"/>
        </svg>
    @endif

    @unless ($markOnly)
        <span class="leading-tight">
            <span class="block text-lg font-extrabold tracking-tight {{ $title }}">OJS BRIDA</span>
            <span class="block text-[0.6875rem] font-medium uppercase tracking-wide {{ $sub }}">Kota Makassar</span>
        </span>
    @endunless
</span>