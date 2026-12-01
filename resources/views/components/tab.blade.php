{{-- components/tab.blade.php -- Satu tab di <x-tab-list>; satu-satunya tempat gaya tab dasbor. Dengan `href` berupa tautan
     antarhalaman (aktif = aria-current="page"), tanpa `href` berupa tombol tab dalam satu halaman (aktif =
     aria-selected="true", mis. lewat x-bind:aria-selected). `pill-below-lg`: di bawah lg tampil sebagai pil, dipakai untuk
     tingkat kedua yang berada di bawah baris tab lain. --}}
@props(['href' => null, 'icon' => null, 'pillBelowLg' => false])

@php
    $classes = [
        'inline-flex items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-muted transition hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold/50',
        'aria-selected:border-gold aria-selected:text-ink aria-[current=page]:border-gold aria-[current=page]:text-ink',
        'max-lg:rounded-full max-lg:border-0 max-lg:bg-sand max-lg:px-3.5 max-lg:py-1.5 max-lg:text-ink-soft max-lg:hover:bg-line max-lg:aria-[current=page]:bg-navy max-lg:aria-[current=page]:text-white' => $pillBelowLg,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="h-4 w-4 shrink-0" />@endif
        {{ $slot }}
    </a>
@else
    <button type="button" role="tab" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="h-4 w-4 shrink-0" />@endif
        {{ $slot }}
    </button>
@endif
