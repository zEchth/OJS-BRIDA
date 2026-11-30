{{-- public/home.blade.php
     Beranda portal: pembuka rata tengah setinggi satu layar (min-h-hero), siluet latar opsional dari public/images/hero-siluet.svg|png, dengan kolom cari dan tautan "Lihat jurnal" ke #jurnal, direktori jurnal (judul bagian rata tengah, tautan di bawah isi, teks kartu rata kiri; unggulan lebih dulu; kartu bersampul besar dengan tombol Lihat jurnal dan Terbitan terbaru, dua kolom di lg, lebar kartu tetap dan baris yang tidak penuh di tengah),
     lalu artikel terbaru per jurnal (paling banyak tiga kartu selebar sepertiga bagian berapa pun jumlahnya, di tengah bila kurang dari tiga, tombol kiri/kanan untuk berpindah jurnal). Pembuka berlatar merah tua (maroon) bergradien dengan teks putih dan siluet gelap 25%; Jurnal berlatar krem, Artikel terbaru di pita maroon sangat muda (bg-maroon-soft) tanpa siluet; kepala kedua bagian memakai x-section-heading (judul besar rata tengah).
     Gerak: pembuka memudar naik saat dibuka, bagian lain muncul saat digulir (data-reveal, app.js),
     kartu carousel masuk dari arah tombol yang ditekan (.slide-in). Semua mati bila pengguna memilih "kurangi gerak".
     Butuh: $journals, $latestIssues ([journal_id => ?Issue]), $articleGroups (PublicCatalog::latestArticlesByJournal). --}}
@php
    $enter = 'animate-fade-up motion-reduce:animate-none';
    $arrow = 'inline-block transition-transform duration-200 group-hover:translate-x-1';
@endphp
<x-layouts.public title="Beranda">
    {{-- Pembuka --}}
    <section class="relative isolate flex min-h-hero flex-col overflow-hidden bg-linear-to-b from-maroon to-maroon-dark text-white">
        <x-silhouette class="inset-x-0 bottom-0 -z-10 mx-auto h-auto max-h-[70%] w-full max-w-page object-contain object-bottom opacity-25" />
        <div class="mx-auto flex w-full max-w-page flex-1 flex-col justify-center px-page pb-28 pt-10 text-center">
            <h1 class="mx-auto max-w-5xl text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-6xl {{ $enter }}" style="animation-delay: 80ms">
                Sistem Informasi Publikasi Ilmiah Daerah
            </h1>
            <p class="mx-auto mt-5 max-w-4xl text-base leading-relaxed text-white/85 sm:text-lg {{ $enter }}" style="animation-delay: 160ms">
                Jurnal ilmiah yang dikelola Badan Riset dan Inovasi Daerah Kota Makassar. Cari artikel menurut judul, kata kunci, atau nama penulis.
            </p>

            <form method="GET" action="{{ route('portal') }}" role="search" class="mx-auto mt-8 flex w-full max-w-4xl flex-col gap-2 text-left sm:flex-row {{ $enter }}" style="animation-delay: 240ms">
                <input type="hidden" name="type" value="artikel">
                <x-search-field class="flex-1 border-white/40" placeholder="Judul, kata kunci, atau penulis" />
                <x-button type="submit" variant="gold" :spin="false" class="sm:px-6">Cari</x-button>
            </form>
        </div>

        <div class="flex justify-center pb-6 {{ $enter }}" style="animation-delay: 320ms">
            <a href="#jurnal" class="group inline-flex flex-col items-center gap-1 rounded-md px-3 py-1.5 text-sm font-semibold text-white/80 transition hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-light/70">
                Lihat jurnal
                <x-icon name="chevron-down" class="h-5 w-5 text-gold-light motion-safe:animate-bounce" />
            </a>
        </div>
    </section>

    {{-- Direktori jurnal --}}
    <section id="jurnal" aria-labelledby="judul-jurnal" class="mx-auto max-w-page scroll-mt-16 px-page py-16 sm:py-20">
        <x-section-heading title="Jurnal" id="judul-jurnal" />

        @if ($journals->isEmpty())
            <x-empty-state title="Belum ada jurnal" class="mt-8">
                Jurnal akan tampil di sini setelah diaktifkan oleh admin.
            </x-empty-state>
        @else
            {{-- Dua kolom di layar lg ke atas; lebar kartu tetap setengah bagian, dan baris yang tidak penuh berada di tengah.
                 Bila hanya ada satu jurnal, kartunya selebar bagian supaya tidak menyisakan ruang kosong di kiri-kanan. --}}
            <ul class="mt-8 flex flex-wrap justify-center gap-5">
                @foreach ($journals as $index => $journal)
                    @php
                        $latestIssue = $latestIssues[$journal->id] ?? null;
                        $journalUrl  = route('journal.home', ['journal' => $journal]);
                    @endphp
                    <li @class(['w-full', 'lg:w-[calc((100%-var(--spacing)*5)/2)]' => $journals->count() > 1]) data-reveal style="--reveal-delay: {{ min($index, 5) * 70 }}ms">
                        <article class="group flex h-full flex-col gap-5 rounded-xl border border-line-strong bg-white p-panel shadow-card transition duration-300 hover:border-gold/40 hover:shadow-card-hover motion-safe:hover:-translate-y-1 sm:flex-row sm:p-6">
                            <a href="{{ $journalUrl }}" class="shrink-0 self-center sm:self-start" tabindex="-1" aria-hidden="true">
                                <x-journal-cover :journal="$journal" size="lg" />
                            </a>

                            <div class="flex min-w-0 flex-1 flex-col">
                                @if ($journal->is_featured || $journal->accreditation)
                                    <div class="mb-2 flex flex-wrap items-center gap-2">
                                        @if ($journal->is_featured)
                                            <span class="eyebrow font-semibold text-gold-dark">Unggulan</span>
                                        @endif
                                        @if ($journal->accreditation)
                                            <x-badge tone="warn">{{ $journal->accreditation }}</x-badge>
                                        @endif
                                    </div>
                                @endif
                                <h3 class="text-lg font-bold leading-snug tracking-tight text-ink">
                                    <a href="{{ $journalUrl }}" class="transition-colors group-hover:text-gold-dark hover:underline">{{ $journal->name }}</a>
                                </h3>
                                @if ($journal->description)
                                    <p class="mt-2 line-clamp-4 text-sm leading-relaxed text-ink-soft">{{ $journal->description }}</p>
                                @endif
                                @if ($journal->eissn || $journal->issn || $latestIssue)
                                    <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                                        @if ($journal->eissn)
                                            <span>e-ISSN {{ $journal->eissn }}</span>
                                        @endif
                                        @if ($journal->issn)
                                            <span>p-ISSN {{ $journal->issn }}</span>
                                        @endif
                                        @if ($latestIssue)
                                            <span>{{ $latestIssue->label() }}</span>
                                        @endif
                                    </p>
                                @endif
                                <div class="mt-auto flex flex-wrap gap-2 pt-4">
                                    <x-button :href="$journalUrl">
                                        Lihat jurnal<span class="sr-only">: {{ $journal->name }}</span>
                                    </x-button>
                                    @if ($latestIssue)
                                        <x-button variant="outline" :href="route('journal.issue', ['journal' => $journal, 'issue' => $latestIssue->id])">
                                            Terbitan terbaru<span class="sr-only">: {{ $journal->name }}</span>
                                        </x-button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="mt-6 text-center" data-reveal>
            <a href="{{ route('portal', ['type' => 'jurnal']) }}" class="group text-sm font-semibold text-gold-dark hover:underline">Cari jurnal <span class="{{ $arrow }}">→</span></a>
        </p>
    </section>

    {{-- Artikel terbaru per jurnal: pita selebar layar berwarna maroon sangat muda, menyambung ke pembuka --}}
    <section aria-labelledby="judul-artikel" class="border-t border-line bg-maroon-soft">
        <div class="mx-auto max-w-page px-page pb-36 pt-16 sm:pb-44 sm:pt-20">
            <x-section-heading title="Artikel terbaru" id="judul-artikel" />

            @if ($articleGroups->isEmpty())
                <p class="mt-8 py-10 text-center text-sm text-ink-soft" data-reveal>Belum ada artikel yang diterbitkan.</p>
            @else
                {{-- Satu jurnal per tampilan; tombol kiri/kanan berputar ke jurnal lain. dir menentukan arah masuk kartu. Tanpa JavaScript hanya jurnal pertama yang tampil. --}}
                <div class="mt-8" data-reveal style="--reveal-delay: 80ms"
                     x-data="{ current: 0, dir: 1, total: {{ $articleGroups->count() }}, go(step) { this.dir = step; this.current = (this.current + step + this.total) % this.total } }"
                     x-bind:style="{ '--slide-dir': dir }"
                     x-on:keydown.left="go(-1)" x-on:keydown.right="go(1)">
                    <div class="flex items-center gap-3">
                        <div class="min-w-0 flex-1 overflow-hidden" aria-live="polite">
                            @foreach ($articleGroups as $index => $group)
                                @php $groupJournal = $group['journal']; @endphp
                                <div x-show="current === {{ $index }}" @if ($index > 0) x-cloak @endif class="slide-in flex flex-wrap items-baseline gap-x-4 gap-y-1">
                                    <h3 class="min-w-0 text-lg font-bold leading-snug tracking-tight text-ink">
                                        <a href="{{ route('journal.home', ['journal' => $groupJournal]) }}" class="transition-colors hover:text-gold-dark">{{ $groupJournal->name }}</a>
                                    </h3>
                                    <a href="{{ route('journal.archive', ['journal' => $groupJournal]) }}" class="group shrink-0 text-xs font-semibold text-gold-dark hover:underline">Lihat arsip edisi <span class="{{ $arrow }}">→</span></a>
                                </div>
                            @endforeach
                        </div>

                        @if ($articleGroups->count() > 1)
                            <span class="shrink-0 text-xs tabular-nums text-ink-soft" x-text="(current + 1) + ' / ' + total">1 / {{ $articleGroups->count() }}</span>
                            <div class="flex shrink-0 gap-2">
                                <x-button variant="outline" size="icon" x-on:click="go(-1)" aria-label="Jurnal sebelumnya" title="Jurnal sebelumnya">
                                    <x-icon name="chevron-left" class="h-4 w-4" />
                                </x-button>
                                <x-button variant="outline" size="icon" x-on:click="go(1)" aria-label="Jurnal berikutnya" title="Jurnal berikutnya">
                                    <x-icon name="chevron-right" class="h-4 w-4" />
                                </x-button>
                            </div>
                        @endif
                    </div>

                    @foreach ($articleGroups as $index => $group)
                        @php
                            $groupJournal = $group['journal'];
                            $isSingleArticle = $group['articles']->count() === 1;
                        @endphp
                        {{-- Tiga kolom di layar md ke atas; satu artikel saja tampil selebar bagian dengan cuplikan abstrak lebih panjang --}}
                        <ol x-show="current === {{ $index }}" @if ($index > 0) x-cloak @endif class="mt-5 flex flex-wrap justify-center gap-5" aria-label="Artikel terbaru {{ $groupJournal->name }}">
                            @foreach ($group['articles'] as $position => $article)
                                @php
                                    $issue   = $article->issueArticle?->issue;
                                    $authors = $article->contributors->pluck('author_name')->filter()->implode(', ');
                                @endphp
                                <li @class([
                                        'slide-in group flex w-full flex-col rounded-xl border border-line-strong bg-white p-panel shadow-card transition duration-300 hover:border-gold/40 hover:shadow-card-hover motion-safe:hover:-translate-y-1',
                                        'md:w-[calc((100%-var(--spacing)*10)/3)]' => ! $isSingleArticle,
                                    ])
                                    style="--i: {{ $position + 1 }}">
                                    @if ($issue)
                                        <p class="eyebrow font-semibold text-muted">{{ $issue->label() }}</p>
                                    @endif
                                    <h4 class="mt-2 line-clamp-3 text-base font-bold leading-snug tracking-tight text-ink">
                                        <a href="{{ route('journal.article', [$groupJournal, $article->id]) }}" class="transition-colors group-hover:text-gold-dark hover:underline">{{ $article->title }}</a>
                                    </h4>
                                    @if ($authors !== '')
                                        <p class="mt-2 line-clamp-1 text-compact text-ink-soft">{{ $authors }}</p>
                                    @endif
                                    @if ($article->abstract)
                                        <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-ink-soft">{{ str($article->abstract)->limit($isSingleArticle ? 600 : 240) }}</p>
                                    @endif
                                    <p class="mt-auto flex items-center justify-between gap-3 pt-4 text-xs text-muted">
                                        <span>Diterbitkan {{ \App\Support\Wita::date($article->published_at, 'd M Y') }}</span>
                                        <span class="font-semibold text-gold-dark opacity-0 transition duration-300 group-hover:opacity-100" aria-hidden="true">Baca <span class="{{ $arrow }}">→</span></span>
                                    </p>
                                </li>
                            @endforeach
                        </ol>
                    @endforeach
                </div>
            @endif

            <p class="mt-6 text-center" data-reveal>
                <a href="{{ route('portal', ['type' => 'artikel', 'sort' => 'terbaru']) }}" class="group text-sm font-semibold text-gold-dark hover:underline">Semua artikel <span class="{{ $arrow }}">→</span></a>
            </p>
        </div>
    </section>
</x-layouts.public>
