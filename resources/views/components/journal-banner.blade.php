{{-- Pita judul jurnal di atas halaman publik jurnal (beranda, arsip, edisi). --}}
@props(['journal'])

<div class="bg-navy-soft">
    <div class="mx-auto flex max-w-5xl items-center gap-6 px-6 py-0">
        <x-journal-cover :journal="$journal" size="banner" class="hidden shadow-none! sm:flex" />
        <span class="hidden h-24 w-1 shrink-0 rounded-full bg-gold sm:block"></span>
        <a href="{{ route('journal.home', $journal) }}" class="text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl">{{ $journal->name }}</a>
    </div>
</div>
