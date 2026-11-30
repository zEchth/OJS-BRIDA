@php
    $topics = collect(preg_split('/\R/', (string) $journal->focus_scope))
        ->map(fn ($line) => trim($line))
        ->filter()
        ->values();

    $dots = ['bg-maroon', 'bg-info', 'bg-ok'];
    $reviewLabels = ['double_blind' => 'Double blind', 'single_blind' => 'Single blind', 'open' => 'Open review'];
    $accessLabels = ['open_access' => 'Open access', 'delayed_open_access' => 'Delayed open access', 'subscription' => 'Berlangganan'];
@endphp

<x-layouts.public :title="$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-page px-page py-10">
        <section class="grid gap-6 rounded-xl border border-line-strong bg-white p-panel shadow-card sm:p-8 lg:grid-cols-3 animate-fade-up motion-reduce:animate-none">
            <div class="min-w-0 lg:col-span-2">
                <span class="inline-block rounded-full bg-maroon-soft px-3 py-1 text-xs font-bold text-maroon">{{ $journal->abbreviation ?: $journal->name }}</span>
                <h1 class="mt-3 text-2xl font-bold leading-snug tracking-tight text-ink sm:text-3xl">{{ $journal->name }}</h1>

                @if ($journal->publisher)
                    <p class="mt-2 text-sm text-muted">{{ $journal->publisher }}</p>
                @endif

                @if ($journal->description)
                    <p class="mt-4 text-sm leading-relaxed text-ink-soft">{{ $journal->description }}</p>
                @endif

                <div class="mt-5 flex flex-wrap items-center gap-2 text-xs font-semibold">
                    @if ($journal->acceptsSubmissions())
                        <span class="rounded-full bg-ok-soft px-3 py-1 text-ok">Sedang menerima naskah</span>
                    @else
                        <span class="rounded-full bg-bad-soft px-3 py-1 text-bad">Tidak menerima naskah</span>
                    @endif
                    @if ($journal->licenseName())
                        <a href="{{ $journal->license_url }}" target="_blank" rel="noopener license" class="rounded-full border border-line-strong px-3 py-1 text-ink-soft transition hover:border-maroon/50 hover:text-maroon">Lisensi: {{ $journal->licenseName() }}</a>
                    @endif
                    @if ($journal->eissn)
                        <span class="rounded-full border border-line-strong px-3 py-1 text-ink-soft">Online ISSN: {{ $journal->eissn }}</span>
                    @endif
                    @if ($journal->issn)
                        <span class="rounded-full border border-line-strong px-3 py-1 text-ink-soft">Print ISSN: {{ $journal->issn }}</span>
                    @endif
                    <span class="rounded-full border border-line-strong px-3 py-1 text-ink-soft">Peer-reviewed · {{ $reviewLabels[$journal->review_type] ?? $journal->review_type }}</span>
                    <span class="rounded-full border border-line-strong px-3 py-1 text-ink-soft">{{ $accessLabels[$journal->access_policy] ?? $journal->access_policy }}</span>
                </div>
            </div>

            @if ($topics->isNotEmpty())
                <div class="h-fit rounded-xl bg-maroon-soft p-5 animate-fade-up motion-reduce:animate-none" style="animation-delay: 160ms">
                    <h2 class="text-base font-bold text-maroon">Fokus jurnal</h2>
                    <ul class="mt-3 space-y-2 text-sm text-ink-soft">
                        @foreach ($topics->take(5) as $topic)
                            <li class="flex items-start gap-3">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $dots[$loop->index % 3] }}"></span>
                                {{ $topic }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="min-w-0 space-y-6 lg:col-span-2" x-data="{ tab: 'tentang' }">
                <section class="rounded-xl border border-line-strong bg-white p-panel sm:p-6 animate-fade-up motion-reduce:animate-none" style="animation-delay: 120ms">
                    <div class="flex w-fit gap-1 rounded-full border border-line-strong bg-cream p-1" role="tablist">
                        <button type="button" role="tab" :aria-selected="tab === 'tentang'" @click="tab = 'tentang'"
                                :class="tab === 'tentang' ? 'bg-maroon text-white' : 'text-muted hover:text-maroon'"
                                class="rounded-full px-4 py-1.5 text-sm font-semibold transition">Tentang Jurnal</button>
                        <button type="button" role="tab" :aria-selected="tab === 'rilisan'" @click="tab = 'rilisan'"
                                :class="tab === 'rilisan' ? 'bg-maroon text-white' : 'text-muted hover:text-maroon'"
                                class="rounded-full px-4 py-1.5 text-sm font-semibold transition">Rilisan Terbaru</button>
                    </div>

                    <div x-show="tab === 'tentang'" role="tabpanel" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1" class="mt-6">
                        @if ($journal->description)
                            <p class="text-sm leading-relaxed text-ink">{{ $journal->description }}</p>
                        @endif

                        @if ($topics->isNotEmpty())
                            <h2 class="mt-5 text-base font-bold tracking-tight text-ink">Fokus dan ruang lingkup</h2>
                            <ul class="mt-3 space-y-2 text-sm text-ink">
                                @foreach ($topics as $topic)
                                    <li class="flex items-start gap-3">
                                        <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $dots[$loop->index % 3] }}"></span>
                                        {{ $topic }}
                                    </li>
                                @endforeach
                            </ul>
                        @elseif (! $journal->description)
                            <p class="text-sm text-muted">Informasi jurnal belum diisi.</p>
                        @endif
                    </div>

                    <div x-show="tab === 'rilisan'" x-cloak role="tabpanel" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1" class="mt-6" id="terbitan-terbaru">
                        @if ($latestIssue)
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-lg font-bold text-ink">
                                        Current Issue:
                                        <a href="{{ route('journal.issue', [$journal, $latestIssue]) }}" class="text-info hover:underline">{{ $latestIssue->label() }}</a>
                                    </p>
                                    @if ($latestIssue->title)
                                        <p class="mt-1 text-sm text-ink-soft">{{ $latestIssue->title }}</p>
                                    @endif
                                    @if ($latestIssue->published_at)
                                        <p class="mt-2 text-sm text-ink-soft"><span class="font-bold text-maroon">Published:</span> {{ \App\Support\Wita::date($latestIssue->published_at, 'Y-m-d') }}</p>
                                    @endif
                                </div>
                                <a href="{{ route('journal.issue', [$journal, $latestIssue]) }}" class="group hidden sm:block">
                                    <x-issue-cover :issue="$latestIssue" :journal="$journal" size="md" class="transition duration-300 motion-safe:group-hover:-translate-y-1 group-hover:shadow-cover-hover" />
                                </a>
                            </div>

                            <h2 class="mt-6 text-base font-bold tracking-tight text-ink">Artikel</h2>

                            <div class="mt-3 space-y-3">
                                @forelse ($issueArticles as $item)
                                    <x-article-card :submission="$item->submission" in-journal
                                                    :pages="$item->page_start ? $item->page_start.($item->page_end ? '–'.$item->page_end : '') : null" />
                                @empty
                                    <p class="rounded-lg border border-dashed border-line-strong px-4 py-8 text-center text-sm text-muted">Edisi ini belum memuat artikel.</p>
                                @endforelse
                            </div>

                            <div class="mt-5">
                                <x-button variant="outline" :href="route('journal.archive', $journal)">Lihat semua rilisan</x-button>
                            </div>
                        @else
                            <p class="rounded-lg border border-dashed border-line-strong px-4 py-8 text-center text-sm text-muted">Belum ada artikel yang diterbitkan.</p>
                        @endif
                    </div>
                </section>

                @if ($journal->show_publication_flow)
                    <section class="rounded-xl border border-line-strong bg-white p-panel sm:p-6" data-reveal>
                        <h2 class="text-xl font-bold tracking-tight text-ink">Diagram alur publikasi</h2>
                        <p class="mt-1 text-sm text-ink-soft">Visualisasi proses pengajuan, review, dan publikasi artikel di jurnal.</p>

                        <div class="mt-5">
                            <x-publication-flow :steps="$journal->publicationFlow()" />
                        </div>
                    </section>
                @endif
            </div>

            <div>
                <x-journal-sidebar :journal="$journal" />
                <p class="mt-4 px-1 text-xs text-muted">Kontak: {{ $journal->contact_email }}</p>
            </div>
        </div>
    </div>
</x-layouts.public>
