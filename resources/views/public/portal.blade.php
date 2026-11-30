@php
    $searched = $q !== '';

    $meta = [
        'jurnal' => [
            'sub'     => 'Temukan jurnal ilmiah berdasarkan nama jurnal.',
            'heading' => 'Jurnal yang Ditemukan',
            'empty'   => 'Belum ada jurnal yang sesuai',
            'noun'    => 'jurnal',
        ],
        'artikel' => [
            'sub'     => 'Telusuri publikasi ilmiah melalui judul atau kata kunci artikel.',
            'heading' => 'Artikel yang Ditemukan',
            'empty'   => 'Belum ada artikel yang sesuai',
            'noun'    => 'artikel',
        ],
        'penulis' => [
            'sub'     => 'Temukan penulis dan daftar publikasi ilmiah yang terkait dengan namanya.',
            'heading' => 'Publikasi Terkait Penulis',
            'empty'   => 'Belum ada publikasi terkait penulis yang sesuai',
            'noun'    => 'publikasi terkait penulis',
        ],
    ];

    $m    = $meta[$type];
    $tabs = ['jurnal' => 'Jurnal', 'artikel' => 'Artikel', 'penulis' => 'Penulis'];
@endphp

<x-layouts.public title="Pencarian">
    <div class="mx-auto max-w-6xl px-page">
        <nav class="py-5 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            / {{ $searched ? 'Hasil Pencarian' : 'Pencarian' }}
        </nav>

        <section class="mx-auto max-w-4xl py-4 text-center animate-fade-up motion-reduce:animate-none">
            <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                {{ $searched ? 'Hasil Pencarian' : 'Halaman Pencarian' }}
            </h1>

            <p class="mx-auto mt-3 max-w-3xl text-sm leading-relaxed text-ink-soft sm:text-base">
                @if ($searched)
                    {{ $m['sub'] }}
                @else
                    Temukan jurnal ilmiah berdasarkan nama jurnal. Telusuri publikasi ilmiah melalui judul atau kata kunci artikel.
                    Temukan penulis dan daftar publikasi ilmiah yang terkait dengan yang dimasukkan.
                @endif
            </p>

            <form method="GET" action="{{ route('portal') }}" class="mx-auto mt-8 max-w-4xl">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="flex items-center gap-2 rounded-lg border border-line-strong bg-white p-1.5 shadow-sm">
                    <x-icon name="search" class="ml-3 h-5 w-5 shrink-0 text-muted" />
                    <input
                        type="text"
                        name="q"
                        value="{{ $q }}"
                        placeholder="Cari jurnal, artikel, atau penulis"
                        class="min-w-0 flex-1 border-0 bg-transparent px-2 py-2 text-sm text-ink placeholder:text-muted focus:outline-none"
                    >
                    <x-button type="submit" variant="maroon" size="sm">Cari</x-button>
                </div>
            </form>

            <div class="mt-6 flex justify-center gap-2">
                @foreach ($tabs as $key => $label)
                    <a
                        href="{{ route('portal', array_filter(['type' => $key, 'q' => $q])) }}"
                        class="rounded-md border px-5 py-2 text-sm font-medium transition {{ $type === $key ? 'border-maroon bg-maroon text-white' : 'border-line-strong bg-white text-ink hover:bg-sand' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        @if ($searched)
            <section class="py-10">
                @if ($type === 'penulis' && $authors->isNotEmpty())
                    <div class="mb-8 space-y-3">
                        @foreach ($authors as $author)
                            <div class="flex items-center gap-4 rounded-xl border border-line-strong bg-white px-5 py-4" data-reveal style="--reveal-delay: {{ min($loop->index, 4) * 70 }}ms">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-sand text-sm font-bold text-ink">
                                    {{ str($author->name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-lg font-bold text-ink">{{ $author->name }}</p>
                                    <p class="text-sm text-muted">{{ $author->affiliation ?: 'Afiliasi belum dicantumkan' }} · {{ $author->total }} artikel</p>
                                </div>
                            </div>
                        @endforeach
                        <p class="px-1 text-xs text-muted">Penulis dengan nama yang sama digabung menjadi satu, sehingga jumlah artikel bisa mencakup lebih dari satu orang.</p>
                    </div>
                @endif

                @if (in_array($type, ['artikel', 'penulis'], true))
                    <form method="GET" action="{{ route('portal') }}">
                        <input type="hidden" name="type" value="{{ $type }}">
                        <input type="hidden" name="q" value="{{ $q }}">

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <h2 class="text-xl font-bold tracking-tight text-ink">{{ $m['heading'] }}</h2>

                            <div class="w-full sm:w-56">
                                <label for="sort" class="mb-1 block text-xs font-semibold text-ink-soft">Urutkan berdasarkan</label>
                                <select id="sort" name="sort" onchange="this.form.submit()" class="select-chevron w-full rounded-md border border-control bg-white py-2.5 pl-3 text-sm focus:border-gold focus:outline-none">
                                    <option value="relevan" @selected($sort === 'relevan')>Paling relevan</option>
                                    <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col gap-4 rounded-xl bg-sand/70 p-5 sm:flex-row">
                            <div class="sm:w-72">
                                <label for="jurnal" class="mb-1 block text-xs font-semibold text-ink-soft">Jurnal</label>
                                <select id="jurnal" name="jurnal" onchange="this.form.submit()" class="select-chevron w-full rounded-md border border-control bg-white py-2.5 pl-3 text-sm focus:border-gold focus:outline-none">
                                    <option value="">Semua jurnal</option>
                                    @foreach ($journalOptions as $option)
                                        <option value="{{ $option->slug }}" @selected($journalFilter?->id === $option->id)>{{ $option->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($type === 'artikel')
                                <div class="sm:w-48">
                                    <label for="tahun" class="mb-1 block text-xs font-semibold text-ink-soft">Tahun terbit</label>
                                    <select id="tahun" name="tahun" onchange="this.form.submit()" class="select-chevron w-full rounded-md border border-control bg-white py-2.5 pl-3 text-sm focus:border-gold focus:outline-none">
                                        <option value="">Semua tahun</option>
                                        @foreach ($yearOptions as $option)
                                            <option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    </form>
                @else
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <h2 class="text-xl font-bold tracking-tight text-ink">{{ $m['heading'] }}</h2>

                        @if ($type === 'jurnal' && $journals && $journals->count())
                            <form method="GET" action="{{ route('portal') }}" class="w-full sm:w-56">
                                <input type="hidden" name="type" value="jurnal">
                                <input type="hidden" name="q" value="{{ $q }}">
                                <label for="sort" class="mb-1 block text-xs font-semibold text-ink-soft">Urutkan berdasarkan</label>
                                <select id="sort" name="sort" onchange="this.form.submit()" class="select-chevron w-full rounded-md border border-control bg-white py-2.5 pl-3 text-sm focus:border-gold focus:outline-none">
                                    <option value="relevan" @selected($sort === 'relevan')>Paling relevan</option>
                                    <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
                                </select>
                            </form>
                        @endif
                    </div>
                @endif

                <div class="mt-6">
                    @if ($type === 'jurnal' && $journals && $journals->count())
                        <div class="space-y-4">
                            @foreach ($journals as $journal)
                                <article class="flex flex-col gap-5 rounded-xl border border-line-strong bg-white p-panel sm:flex-row sm:p-6" data-reveal style="--reveal-delay: {{ min($loop->index, 4) * 70 }}ms">
                                    <x-journal-cover :journal="$journal" size="lg" />

                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-lg font-bold tracking-tight leading-snug text-ink">{{ $journal->name }}</h3>

                                        @if ($journal->publisher)
                                            <p class="mt-1 text-sm text-muted">{{ $journal->publisher }}</p>
                                        @endif

                                        @if ($journal->description)
                                            <p class="mt-3 text-sm text-ink-soft">{{ str($journal->description)->limit(200) }}</p>
                                        @endif

                                        <div class="mt-4 flex flex-wrap items-center gap-3">
                                            @if ($journal->accreditation)
                                                <x-badge tone="warn">{{ $journal->accreditation }}</x-badge>
                                            @endif
                                            @if ($journal->eissn)
                                                <span class="text-xs text-muted">e-ISSN {{ $journal->eissn }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-start">
                                        <x-button variant="maroon" size="sm" :href="route('journal.home', ['journal' => $journal])">
                                            Lihat Jurnal <x-icon name="arrow-right" class="h-4 w-4" />
                                        </x-button>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="mt-6 flex flex-col items-center justify-between gap-4 text-sm text-muted sm:flex-row">
                            <p>Menampilkan {{ $journals->count() }} dari {{ $journals->total() }} jurnal</p>
                            <div>{{ $journals->links() }}</div>
                        </div>
                    @elseif (in_array($type, ['artikel', 'penulis'], true) && $articles && $articles->count())
                        <div class="space-y-4">
                            @foreach ($articles as $article)
                                <x-article-card :submission="$article" show-journal />
                            @endforeach
                        </div>

                        <div class="mt-6 flex flex-col items-center justify-between gap-4 text-sm text-muted sm:flex-row">
                            <p>Menampilkan {{ $articles->firstItem() }}–{{ $articles->lastItem() }} dari {{ $articles->total() }} artikel</p>
                            <div>{{ $articles->links() }}</div>
                        </div>
                    @else
                        <x-empty-state :title="$m['empty']">
                            Kami belum menemukan {{ $m['noun'] }} untuk “{{ $q }}”. Coba ubah kata kunci Anda agar pencarian lebih luas.
                            <div class="mt-5">
                                <a href="{{ route('home') }}" class="text-sm font-bold text-maroon hover:underline">Jelajahi Arsip →</a>
                            </div>
                            <p class="mt-5 text-xs text-muted">Ubah kata kunci pada kolom pencarian di atas, lalu pilih Cari.</p>
                        </x-empty-state>
                    @endif
                </div>
            </section>
        @else
            <div class="pb-24"></div>
        @endif
    </div>
</x-layouts.public>