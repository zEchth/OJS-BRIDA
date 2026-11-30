{{-- components/section-heading.blade.php
     Kepala bagian beranda: judul besar berhuruf kapital (lewat CSS uppercase, teks aslinya tetap sentence case) rata tengah, dengan label kecil emas berhuruf kapital (eyebrow) dan satu kalimat
     penjelas (slot) yang keduanya opsional. Props: title, eyebrow (opsional), id (opsional, untuk aria-labelledby bagian). --}}
@props(['title', 'eyebrow' => null, 'id' => null])

<div {{ $attributes->merge(['class' => 'text-center']) }} data-reveal>
    @if ($eyebrow)
        <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-maroon">{{ $eyebrow }}</p>
    @endif
    <h2 @if ($id) id="{{ $id }}" @endif class="text-3xl font-extrabold uppercase tracking-wide text-maroon sm:text-4xl">{{ $title }}</h2>
    @if ($slot->isNotEmpty())
        <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-ink-soft">{{ $slot }}</p>
    @endif
</div>
