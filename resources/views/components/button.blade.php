{{-- components/button.blade.php
     variant : primary | gold | outline | ghost | danger | soft
     size    : xs | sm | md | lg | icon (kotak 36px, 44px di layar sentuh untuk aksi baris tabel)
     spin    : tombol submit otomatis menampilkan spinner setelah form dikirim (matikan dengan :spin="false") --}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'size' => 'md', 'spin' => true])

@php
    $base = 'relative inline-flex items-center justify-center gap-2 whitespace-nowrap select-none rounded-md font-semibold transition duration-200 ease-out '
          .'focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 focus-visible:ring-offset-2 '
          .'active:scale-[0.98] motion-safe:hover:-translate-y-px '
          .'disabled:pointer-events-none disabled:translate-y-0 disabled:opacity-50 disabled:shadow-none';

    $sizes = [
        'xs'   => 'px-3 py-1.5 text-xs',
        'sm'   => 'px-4 py-2 text-sm',
        'md'   => 'px-5 py-3 text-sm',
        'lg'   => 'px-6 py-3.5 text-base',
        'icon' => 'h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 text-sm',
    ];

    $variants = [
        'primary' => 'bg-navy text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.12),0_1px_2px_rgb(15_27_51/0.25)] hover:bg-navy-soft hover:shadow-[inset_0_1px_0_rgb(255_255_255/0.12),0_6px_16px_-6px_rgb(15_27_51/0.5)]',
        'gold'    => 'bg-gold text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.18),0_1px_2px_rgb(169_106_16/0.35)] hover:bg-gold-dark hover:shadow-[inset_0_1px_0_rgb(255_255_255/0.18),0_6px_16px_-4px_rgb(199_129_26/0.55)]',
        'outline' => 'border border-line-strong bg-white text-ink shadow-xs hover:border-navy/25 hover:bg-sand',
        'ghost'   => 'text-ink hover:bg-sand',
        'soft'    => 'bg-gold-soft text-gold-dark hover:bg-gold/20',
        'danger'  => 'bg-bad text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_1px_2px_rgb(192_57_43/0.35)] hover:bg-bad/90 hover:shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_6px_16px_-4px_rgb(192_57_43/0.5)]',
    ];

    $classes  = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
    $isSubmit = ! $href && $type === 'submit' && $spin;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button
        type="{{ $type }}"
        @if ($isSubmit)
            x-data="{ busy: false }"
            x-init="$el.form?.addEventListener('submit', e => setTimeout(() => { if (e.submitter === $el && ! e.defaultPrevented) busy = true }, 0))"
            x-on:pageshow.window="busy = false"
            x-bind:aria-busy="busy"
            x-bind:class="busy && 'pointer-events-none opacity-80'"
        @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($isSubmit)
            <svg x-show="busy" x-cloak class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
        @endif
        {{ $slot }}
    </button>
@endif
