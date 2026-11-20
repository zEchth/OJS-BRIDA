{{-- components/journal-link-group.blade.php
     Satu kelompok logo bertautan di sidebar publik jurnal. Tidak tampil bila kosong.
     Props : links (koleksi JournalLink aktif, atau null), title, delay (ms jeda muncul saat digulir). --}}
@props(['links' => null, 'title', 'delay' => 0])

@if ($links && $links->isNotEmpty())
    <section class="rounded-xl border border-line-strong bg-white p-panel" data-reveal style="--reveal-delay: {{ (int) $delay }}ms">
        <h2 class="border-b-2 border-navy pb-2 text-lg font-bold tracking-tight text-ink">{{ $title }}</h2>
        <ul class="mt-3 grid grid-cols-2 gap-2">
            @foreach ($links as $link)
                <li>
                    <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" title="{{ $link->name }}"
                       class="flex h-14 items-center justify-center rounded-md border border-line-strong bg-white p-2 transition hover:border-gold hover:bg-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                        @if ($link->imageUrl())
                            <img src="{{ $link->imageUrl() }}" alt="{{ $link->name }}" loading="lazy" class="max-h-full max-w-full object-contain">
                        @else
                            <span class="text-center text-xs font-semibold leading-tight text-navy">{{ $link->name }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
