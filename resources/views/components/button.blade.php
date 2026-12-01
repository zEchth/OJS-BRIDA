{{-- components/button.blade.php
     variant : primary | gold | outline | ghost | danger | soft | maroon | maroon-outline | light
               (maroon, maroon-outline, dan light hanya untuk halaman publik, senada SIGAP BRIDA; light = putih bertulisan maroon di atas latar maroon)
     size    : xs (ringkas) | sm (bawaan, untuk semua tombol) | lg (±44px, setinggi input; tombol utama halaman masuk/daftar) | icon (kotak 36px, 44px di layar sentuh untuk aksi baris tabel)
     spin    : tombol submit otomatis menampilkan spinner setelah form dikirim (matikan dengan :spin="false") --}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'size' => 'sm', 'spin' => true])

@php
    $base = 'relative inline-flex items-center justify-center gap-2 whitespace-nowrap select-none rounded-md font-semibold transition duration-200 ease-out '
          .'focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 focus-visible:ring-offset-2 '
          .'active:scale-[0.98] motion-safe:hover:-translate-y-px '
          .'disabled:pointer-events-none disabled:translate-y-0 disabled:opacity-50 disabled:shadow-none';

    $sizes = [
        'xs'   => 'px-2.5 py-1 text-xs',
        'sm'   => 'px-4 py-2 text-sm',
        'lg'   => 'px-6 py-3 text-sm',
        'icon' => 'h-9 w-9 pointer-coarse:h-11 pointer-coarse:w-11 text-sm',
    ];

    $variants = [
        'primary' => 'bg-navy text-white shadow-btn-navy hover:bg-navy-soft hover:shadow-btn-navy-hover',
        'gold'    => 'bg-gold text-ink shadow-btn-gold hover:bg-gold-light hover:shadow-btn-gold-hover',
        'outline' => 'border border-line-strong bg-white text-ink shadow-xs hover:border-navy/25 hover:bg-sand',
        'ghost'   => 'text-ink hover:bg-sand',
        'soft'    => 'bg-gold-soft text-gold-dark hover:bg-gold/20',
        'danger'  => 'bg-bad text-white shadow-btn-danger hover:bg-bad/90 hover:shadow-btn-danger-hover',
        'maroon'  => 'bg-maroon text-white shadow-xs hover:bg-maroon-dark hover:shadow-card-hover',
        'maroon-outline' => 'border border-maroon bg-white text-maroon hover:bg-maroon hover:text-white',
        'light'   => 'bg-white text-maroon shadow-xs hover:bg-white/90',
    ];

    $classes  = $base.' '.($sizes[$size] ?? $sizes['sm']).' '.($variants[$variant] ?? $variants['primary']);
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
            x-on:leave-cancelled.window="busy = false"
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
