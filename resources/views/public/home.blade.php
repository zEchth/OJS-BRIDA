<x-layouts.public title="Beranda">
    {{-- Hero --}}
    <section class="px-6 pb-14 pt-16 text-center">
        <h1 class="mx-auto max-w-4xl text-4xl font-normal tracking-tight text-ink sm:text-5xl">
            Pusat Informasi Publikasi Ilmiah Daerah
        </h1>
        <p class="mx-auto mt-4 max-w-2xl text-base text-ink/70">
            Akses dan temukan berbagai publikasi ilmiah, jurnal, serta hasil penelitian dari Kota Makassar.
        </p>
        <div class="mt-8">
            <x-button :href="route('portal')">
                <x-icon name="search" class="h-4 w-4" />
                Cari Jurnal, Artikel, atau Penulis
            </x-button>
        </div>
    </section>

    {{-- Jurnal Unggulan --}}
    @if ($featured->isNotEmpty())
        <section class="bg-sand px-6 py-14">
            <div class="mx-auto max-w-5xl">
                <h2 class="text-center text-xl font-bold uppercase tracking-wide text-ink">Jurnal Unggulan</h2>

                @php
                    $columns = match ($featured->count()) {
                        1       => 'md:grid-cols-1',
                        2       => 'md:grid-cols-2',
                        default => 'md:grid-cols-3',
                    };
                @endphp

                {{-- Tanpa kartu dan tanpa pembatas: menyatu dengan latar halaman, jarak diatur padding --}}
                <div class="mt-6 grid gap-x-8 gap-y-6 {{ $columns }}">
                    @foreach ($featured as $journal)
                        <a href="{{ route('journal.home', ['journal' => $journal]) }}"
                           class="group flex flex-col items-center gap-5 rounded-xl px-6 py-8 text-center focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                            <x-journal-cover :journal="$journal" size="xl" class="transition duration-300 motion-safe:group-hover:-translate-y-1 group-hover:shadow-lg" />
                            <div class="flex min-w-0 flex-col items-center gap-2">
                                <h3 class="line-clamp-3 text-base font-bold leading-snug text-ink underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:text-gold-dark group-hover:decoration-gold group-focus-visible:text-gold-dark group-focus-visible:decoration-gold">{{ $journal->name }}</h3>
                                @if ($journal->eissn)
                                    <p class="text-xs text-muted">e-ISSN: {{ $journal->eissn }}</p>
                                @endif
                                @if ($journal->accreditation)
                                    <x-badge tone="warn">{{ $journal->accreditation }}</x-badge>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Semua Jurnal --}}
    <section class="px-6 py-14">
        <div class="mx-auto max-w-5xl">
            <h2 class="text-center text-xl font-bold uppercase tracking-wide text-ink">Semua Jurnal</h2>

            @if ($journals->isEmpty())
                <x-empty-state title="Belum ada jurnal" class="mt-8">
                    Jurnal akan tampil di sini setelah diaktifkan oleh admin.
                </x-empty-state>
            @else
                <div class="mt-8 grid gap-5 md:grid-cols-2">
                    @foreach ($journals as $journal)
                        <article class="flex gap-5 rounded-xl border border-line-strong bg-white p-5">
                            <x-journal-cover :journal="$journal" size="md" />

                            <div class="flex min-w-0 flex-1 flex-col">
                                <h3 class="line-clamp-3 text-base font-bold leading-snug text-ink underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:text-gold-dark group-hover:decoration-gold group-focus-visible:text-gold-dark group-focus-visible:decoration-gold">{{ $journal->name }}</h3>

                                @if ($journal->description)
                                    <p class="mt-3 line-clamp-2 text-xs text-muted">{{ $journal->description }}</p>
                                @endif

                                <div class="mt-auto flex flex-wrap gap-2 pt-4">
                                    <a href="{{ route('journal.home', ['journal' => $journal]) }}"
                                       class="rounded-full bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-wide text-white transition hover:bg-navy-soft">
                                        Lihat Jurnal
                                    </a>
                                    <a href="{{ route('journal.home', ['journal' => $journal]) }}#terbitan-terbaru"
                                       class="rounded-full bg-navy px-4 py-2 text-[11px] font-bold uppercase tracking-wide text-white transition hover:bg-navy-soft">
                                        Terbitan Terbaru
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Artikel Terbaru --}}
    <section class="px-6 pb-20">
        <div class="mx-auto max-w-5xl">
            <div class="flex items-end justify-between">
                <h2 class="text-2xl font-bold tracking-tight text-ink">Artikel Terbaru</h2>
                <a href="{{ route('portal', ['type' => 'artikel']) }}" class="text-sm font-semibold text-gold hover:text-gold-dark">Jelajahi Arsip →</a>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($articles as $article)
                    <article class="rounded-lg border border-line-strong bg-white px-4 py-3.5 sm:px-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('journal.home', ['journal' => $article->journal_slug]) }}" class="text-xs font-semibold text-gold hover:text-gold-dark">
                                {{ $article->journal_name }}
                            </a>
                            <span class="text-xs text-muted">
                                Diterbitkan {{ \Illuminate\Support\Carbon::parse($article->published_at)->translatedFormat('d M Y') }}
                            </span>
                        </div>

                        <h3 class="mt-1.5 text-base font-bold leading-snug text-ink">{{ $article->title }}</h3>

                        @if ($article->publisher)
                            <p class="mt-1 text-[13px] text-ink/80">{{ $article->publisher }}</p>
                        @endif

                        @if ($article->volume)
                            <p class="mt-0.5 text-[13px] text-info">
                                {{ $article->journal_name }} Vol. {{ $article->volume }} No. {{ $article->number }} ({{ $article->year }})
                            </p>
                        @endif

                        @if ($article->abstract)
                            <p class="mt-2 line-clamp-2 text-[13px] leading-relaxed text-ink/70">{{ str($article->abstract)->limit(240) }}</p>
                        @endif

                        @if ($article->doi)
                            <p class="mt-2 text-xs text-muted">DOI: {{ $article->doi }}</p>
                        @endif
                        {{-- Tombol Unduh PDF dan Kutip ditambahkan di Fase 8 --}}
                    </article>
                @empty
                    <div class="rounded-xl border border-line-strong bg-white px-6 py-10 text-center text-sm text-muted">
                        Belum ada artikel yang diterbitkan.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</x-layouts.public>