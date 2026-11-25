{{-- Pita judul jurnal di atas halaman publik jurnal (beranda, arsip, edisi). Pita biru lebih rendah dari sampul; tengah horizontal sampul sejajar dengan tengah pita. --}}
@props(['journal'])

<div class="relative">
    <div class="absolute inset-x-0 top-1/2 hidden h-40 -translate-y-1/2 bg-navy-soft sm:block"></div>
    <div class="relative mx-auto flex max-w-page items-center gap-6 bg-navy-soft px-page py-6 sm:bg-transparent sm:py-0">
        <x-journal-cover :journal="$journal" size="banner" class="hidden shadow-none! sm:flex" />
        <span class="hidden h-24 w-1 shrink-0 rounded-full bg-gold sm:block"></span>
        <a href="{{ route('journal.home', $journal) }}" class="text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl">{{ $journal->name }}</a>
    </div>
</div>
