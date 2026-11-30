@props(['title', 'subtitle' => null, 'wide' => false, 'width' => null, 'fit' => false])

@php
    /* width: md (bawaan, login) | 2xl (persetujuan Kebijakan Privasi) | 3xl (sama dengan wide, register) */
    $maxWidth = ['md' => 'max-w-md', '2xl' => 'max-w-2xl', '3xl' => 'max-w-3xl'][$width ?? ($wide ? '3xl' : 'md')];
@endphp

{{-- fit: kartu tidak lebih tinggi dari layar (pasangkan dengan <x-layouts.auth fit>, padding py-6) dan isinya menjadi kolom
     flex, supaya satu elemen di dalamnya bisa digulir sendiri dengan min-h-0 overflow-y-auto tanpa halaman ikut bergulir.
     Logo, jarak judul, dan padding kartu dirapatkan agar ruang untuk elemen yang digulir sebesar mungkin. --}}
<div {{ $attributes->merge(['class' => 'relative w-full '.$maxWidth.($fit ? ' flex max-h-[calc(100dvh-3rem)] flex-col sm:p-6' : ' sm:p-8').' rounded-xl border border-line-strong bg-white p-panel shadow-sm']) }}>
    <a href="{{ route('home') }}"
       class="absolute right-4 top-4 rounded-full p-2 text-ink/60 transition hover:bg-sand hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50"
       aria-label="Tutup dan kembali ke beranda">
        <x-icon name="x" class="h-5 w-5" />
    </a>

    <div class="flex justify-center">
        <x-logo :mark-only="true" :size="$fit ? 'md' : 'lg'" />
    </div>

    <h1 @class(['text-center text-2xl font-bold tracking-tight text-ink', 'mt-3' => $fit, 'mt-5' => ! $fit])>{{ $title }}</h1>

    @if ($subtitle)
        <p class="mt-2 text-center text-sm text-ink-soft">{{ $subtitle }}</p>
    @endif

    <div @class(['flex min-h-0 flex-col mt-5' => $fit, 'mt-8' => ! $fit])>
        {{ $slot }}
    </div>
</div>
