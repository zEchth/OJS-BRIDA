{{-- Pita judul jurnal di atas halaman publik jurnal (beranda, arsip, edisi, artikel, dan halaman lain). Latar navy bergradien dengan cahaya emas
     dan siluet bertema jurnal yang memudar ke arah judul. Di layar sm ke atas pita lebih rendah dari sampul; tengah horizontal sampul sejajar
     dengan tengah pita. Di ponsel pita setinggi judul. --}}
@props(['journal'])

<div class="relative">
    <div class="absolute inset-0 overflow-hidden bg-linear-to-r from-navy via-navy-soft to-navy-light sm:top-1/2 sm:bottom-auto sm:h-40 sm:-translate-y-1/2" aria-hidden="true">
        <div class="absolute inset-0 bg-radial-[at_82%_0%] from-gold-light/35 to-transparent to-55%"></div>
        <x-silhouette class="right-0 bottom-0 h-full w-3/4 object-contain object-right-bottom opacity-25 mask-l-from-30% sm:w-1/2 sm:opacity-40" />
    </div>
    <div class="relative mx-auto flex max-w-page items-center gap-6 px-page py-6 sm:py-0">
        <x-journal-cover :journal="$journal" size="banner" class="hidden shadow-none! sm:flex" />
        <span class="hidden h-24 w-1 shrink-0 rounded-full bg-gold sm:block"></span>
        <a href="{{ route('journal.home', $journal) }}" class="text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl">{{ $journal->name }}</a>
    </div>
</div>
