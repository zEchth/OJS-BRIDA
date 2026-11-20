{{-- public/home.blade.php
     Beranda portal: pembuka rata kiri dengan kolom cari dan angka portal, direktori jurnal (unggulan lebih dulu),
     lalu artikel terbaru per jurnal (tiga kartu, tombol kiri/kanan untuk berpindah jurnal). Satu latar krem; antarbagian dipisah garis.
     Gerak: pembuka memudar naik saat dibuka, angka dihitung naik, bagian lain muncul saat digulir (data-reveal, app.js),
     kartu carousel masuk dari arah tombol yang ditekan (.slide-in). Semua mati bila pengguna memilih "kurangi gerak".
     Butuh: $journals, $latestIssues ([journal_id => ?Issue]), $articleGroups (PublicCatalog::latestArticlesByJournal), $stats. --}}
@php
    $enter = 'animate-fade-up motion-reduce:animate-none';
    $arrow = 'inline-block transition-transform duration-200 group-hover:translate-x-1';
@endphp
<x-layouts.public title="Beranda">
    {{-- Pembuka --}}
    <section class="border-b border-line-strong">
        <div class="mx-auto grid max-w-7xl gap-10 px-page pb-14 pt-14 lg:grid-cols-3 lg:items-end lg:gap-16">
            <div class="lg:col-span-2">
                <p class="eyebrow font-semibold text-gold-dark {{ $enter }}">BRIDA Kota Makassar</p>
                <h1 class="mt-3 max-w-3xl text-4xl font-bold tracking-tight text-ink sm:text-5xl {{ $enter }}" style="animation-delay: 80ms">
                    Sistem Informasi Publikasi Ilmiah Daerah
                </h1>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-ink-soft {{ $enter }}" style="animation-delay: 160ms">
                    Jurnal ilmiah yang dikelola Badan Riset dan Inovasi Daerah Kota Makassar. Cari artikel menurut judul, kata kunci, atau nama penulis.
                </p>

                <form method="GET" action="{{ route('portal') }}" role="search" class="mt-8 flex max-w-2xl flex-col gap-2 sm:flex-row {{ $enter }}" style="animation-delay: 240ms">
                    <input type="hidden" name="type" value="artikel">
                    <x-search-field class="flex-1" placeholder="Judul, kata kunci, atau penulis" />
                    <x-button type="submit" :spin="false" class="sm:px-6">Cari</x-button>
                </form>
            </div>

            {{-- Angka portal: satu kartu beraksen emas, ikon per angka; tiga kolom di layar kecil, bertumpuk di kanan pembuka di layar lebar --}}
            <div class="relative overflow-hidden rounded-xl border border-line-strong bg-white shadow-card {{ $enter }}" style="animation-delay: 300ms">
                <span class="absolute inset-x-0 top-0 h-1 bg-linear-to-r from-gold via-gold-light to-gold" aria-hidden="true"></span>
                <dl class="grid grid-cols-3 divide-x divide-line lg:grid-cols-1 lg:divide-x-0 lg:divide-y">
                    @foreach ([['journals', 'Jurnal aktif', 'book-open'], ['articles', 'Artikel terbit', 'file-text'], ['issues', 'Edisi terbit', 'layers']] as $index => [$key, $label, $icon])
                        <div class="group flex flex-col gap-3 px-4 py-5 transition-colors duration-300 hover:bg-gold-soft/40 sm:px-panel lg:flex-row lg:items-center lg:gap-4 {{ $enter }}"
                             style="animation-delay: {{ 380 + $index * 90 }}ms">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-sand text-ink ring-1 ring-inset ring-line-strong transition duration-300 motion-safe:group-hover:scale-110" aria-hidden="true">
                                <x-icon :name="$icon" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <dt class="eyebrow font-semibold text-muted">{{ $label }}</dt>
                                <dd class="mt-0.5 text-3xl font-bold leading-none tabular-nums tracking-tight text-ink"
                                    x-data="countUp({{ (int) $stats[$key] }}, 1000, {{ 440 + $index * 90 }})" x-text="shown">{{ number_format($stats[$key], 0, ',', '.') }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- Direktori jurnal --}}
    <section class="mx-auto max-w-7xl px-page pt-16 sm:pt-20">
        <div class="flex flex-wrap items-baseline justify-between gap-3" data-reveal>
            <h2 class="text-2xl font-bold tracking-tight text-ink">Jurnal</h2>
            <a href="{{ route('portal', ['type' => 'jurnal']) }}" class="group text-sm font-semibold text-gold-dark hover:underline">Cari jurnal <span class="{{ $arrow }}">→</span></a>
        </div>

        @if ($journals->isEmpty())
            <x-empty-state title="Belum ada jurnal" class="mt-6">
                Jurnal akan tampil di sini setelah diaktifkan oleh admin.
            </x-empty-state>
        @else
            {{-- Dua kolom di layar md ke atas supaya baris jurnal tidak menyisakan ruang kosong di kanan; satu kolom di ponsel --}}
            <ul class="mt-5 grid border-t border-line-strong md:grid-cols-2 md:gap-x-12">
                @foreach ($journals as $index => $journal)
                    @php $latestIssue = $latestIssues[$journal->id] ?? null; @endphp
                    <li class="group flex gap-5 border-b border-line py-5" data-reveal style="--reveal-delay: {{ min($index, 5) * 70 }}ms">
                        <a href="{{ route('journal.home', ['journal' => $journal]) }}" class="shrink-0" tabindex="-1" aria-hidden="true">
                            <x-journal-cover :journal="$journal" size="sm" class="transition duration-300 motion-safe:group-hover:-translate-y-1 group-hover:shadow-cover-hover" />
                        </a>

                        <div class="min-w-0 flex-1">
                            @if ($journal->is_featured || $journal->accreditation)
                                <div class="mb-1.5 flex flex-wrap items-center gap-2">
                                    @if ($journal->is_featured)
                                        <span class="eyebrow font-semibold text-gold-dark">Unggulan</span>
                                    @endif
                                    @if ($journal->accreditation)
                                        <x-badge tone="warn">{{ $journal->accreditation }}</x-badge>
                                    @endif
                                </div>
                            @endif
                            <h3 class="text-lg font-bold leading-snug tracking-tight text-ink">
                                <a href="{{ route('journal.home', ['journal' => $journal]) }}" class="underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 group-hover:text-gold-dark hover:decoration-gold">{{ $journal->name }}</a>
                            </h3>
                            @if ($journal->description)
                                <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-ink-soft">{{ $journal->description }}</p>
                            @endif
                            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                                @if ($journal->eissn)
                                    <span>e-ISSN {{ $journal->eissn }}</span>
                                @endif
                                @if ($journal->issn)
                                    <span>p-ISSN {{ $journal->issn }}</span>
                                @endif
                                @if ($latestIssue)
                                    <a href="{{ route('journal.issue', ['journal' => $journal, 'issue' => $latestIssue->id]) }}" class="font-medium text-info hover:underline">Terbitan terbaru: {{ $latestIssue->label() }}</a>
                                @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Artikel terbaru per jurnal --}}
    <section class="mx-auto max-w-7xl px-page pb-36 pt-20 sm:pb-44 sm:pt-24">
        <div class="flex flex-wrap items-baseline justify-between gap-3" data-reveal>
            <h2 class="text-2xl font-bold tracking-tight text-ink">Artikel terbaru</h2>
            <a href="{{ route('portal', ['type' => 'artikel', 'sort' => 'terbaru']) }}" class="group text-sm font-semibold text-gold-dark hover:underline">Semua artikel <span class="{{ $arrow }}">→</span></a>
        </div>

        @if ($articleGroups->isEmpty())
            <p class="mt-5 border-y border-line-strong py-10 text-center text-sm text-muted" data-reveal>Belum ada artikel yang diterbitkan.</p>
        @else
            {{-- Satu jurnal per tampilan; tombol kiri/kanan berputar ke jurnal lain. dir menentukan arah masuk kartu. Tanpa JavaScript hanya jurnal pertama yang tampil. --}}
            <div class="mt-5 border-y border-line-strong py-5" data-reveal style="--reveal-delay: 80ms"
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
                        <span class="hidden shrink-0 text-xs tabular-nums text-muted sm:inline" x-text="(current + 1) + ' / ' + total">1 / {{ $articleGroups->count() }}</span>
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
                    @php $groupJournal = $group['journal']; @endphp
                    <ol x-show="current === {{ $index }}" @if ($index > 0) x-cloak @endif class="mt-5 grid gap-5 md:grid-cols-3" aria-label="Artikel terbaru {{ $groupJournal->name }}">
                        @foreach ($group['articles'] as $position => $article)
                            @php
                                $issue   = $article->issueArticle?->issue;
                                $authors = $article->contributors->pluck('author_name')->filter()->implode(', ');
                            @endphp
                            <li class="slide-in group flex flex-col rounded-xl border border-line-strong bg-white p-panel shadow-card transition duration-300 hover:border-gold/40 hover:shadow-card-hover motion-safe:hover:-translate-y-1"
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
                                    <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-ink-soft">{{ str($article->abstract)->limit(240) }}</p>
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
    </section>
</x-layouts.public>
