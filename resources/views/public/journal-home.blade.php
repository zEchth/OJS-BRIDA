@php
    $topics = collect(preg_split('/\R/', (string) $journal->focus_scope))
        ->map(fn ($line) => trim($line))
        ->filter()
        ->values();

    $accessLabels = ['open_access' => 'Open access', 'delayed_open_access' => 'Delayed open access', 'subscription' => 'Berlangganan'];
    $reviewLabels = ['double_blind' => 'Double blind', 'single_blind' => 'Single blind', 'open' => 'Open review'];
@endphp

<x-layouts.public :title="$journal->name">
    <div class="mx-auto max-w-5xl px-6 py-10">
        <nav class="mb-6 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a> / {{ $journal->abbreviation ?: $journal->name }}
        </nav>

        <section class="rounded-2xl bg-navy p-8 text-white">
            <div class="flex flex-col gap-6 sm:flex-row">
                <x-journal-cover :journal="$journal" size="lg" />

                <div class="min-w-0 flex-1">
                    <h1 class="text-2xl font-bold leading-snug tracking-tight">{{ $journal->name }}</h1>

                    @if ($journal->publisher)
                        <p class="mt-2 text-sm text-white/70">{{ $journal->publisher }}</p>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        @if ($journal->accreditation)
                            <span class="rounded-full bg-gold px-3 py-1 text-white">{{ $journal->accreditation }}</span>
                        @endif
                        @if ($journal->eissn)
                            <span class="rounded-full border border-white/30 px-3 py-1">e-ISSN: {{ $journal->eissn }}</span>
                        @endif
                        @if ($journal->issn)
                            <span class="rounded-full border border-white/30 px-3 py-1">p-ISSN: {{ $journal->issn }}</span>
                        @endif
                        <span class="rounded-full border border-white/30 px-3 py-1">{{ $accessLabels[$journal->access_policy] ?? $journal->access_policy }}</span>
                        <span class="rounded-full border border-white/30 px-3 py-1">Peer-reviewed · {{ $reviewLabels[$journal->review_type] ?? $journal->review_type }}</span>
                    </div>

                    @if ($journal->description)
                        <p class="mt-5 text-sm leading-relaxed text-white/85">{{ $journal->description }}</p>
                    @endif
                </div>
            </div>
        </section>

        <div class="mt-8 grid gap-8 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                @if ($topics->isNotEmpty())
                    <section class="rounded-xl border border-line-strong bg-white p-6">
                        <h2 class="text-lg font-bold text-ink">Fokus dan ruang lingkup</h2>
                        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-ink/90">
                            @foreach ($topics as $topic)
                                <li>{{ $topic }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section id="terbitan-terbaru" class="rounded-xl border border-line-strong bg-white p-6">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <h2 class="text-lg font-bold text-ink">Rilisan terbaru</h2>
                        <a href="{{ route('journal.archive', $journal) }}" class="text-sm font-semibold text-gold hover:text-gold-dark">Lihat arsip →</a>
                    </div>

                    @if ($latestIssue)
                        <p class="mt-2 text-sm text-muted">
                            <a href="{{ route('journal.issue', [$journal, $latestIssue]) }}" class="font-semibold text-ink hover:underline">{{ $latestIssue->label() }}</a>
                            @if ($latestIssue->title) · {{ $latestIssue->title }} @endif
                        </p>
                    @endif

                    <div class="mt-4 space-y-3">
                        @forelse ($articles as $article)
                            <x-article-card :submission="$article" />
                        @empty
                            <p class="rounded-lg border border-dashed border-line-strong px-4 py-8 text-center text-sm text-muted">Belum ada artikel yang diterbitkan.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="h-fit rounded-xl border border-line-strong bg-white p-5">
                <h2 class="text-base font-bold text-ink">Quick Menu</h2>

                @if ($menu->isEmpty())
                    <p class="mt-3 text-sm text-muted">Belum ada halaman.</p>
                @else
                    <ul class="mt-3 space-y-1">
                        @foreach ($menu as $item)
                            <li>
                                <a href="{{ route('journal.page', [$journal, $item->slug]) }}"
                                   class="block rounded-md px-3 py-2 text-sm font-medium text-ink/80 transition hover:bg-cream">
                                    {{ $item->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($templates->isNotEmpty())
                    <h2 class="mt-5 border-t border-line pt-4 text-base font-bold text-ink">Template Manuskrip</h2>
                    <ul class="mt-3 space-y-1">
                        @foreach ($templates as $template)
                            <li>
                                <a href="{{ route('journal.template.download', [$journal, $template]) }}"
                                   class="block rounded-md px-3 py-2 text-sm font-medium text-ink/80 transition hover:bg-cream">
                                    {{ $template->label }}
                                    <span class="block text-xs font-normal text-muted">{{ strtoupper(pathinfo($template->file_name, PATHINFO_EXTENSION)) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <h2 class="mt-5 border-t border-line pt-4 text-base font-bold text-ink">Terbitan</h2>
                <ul class="mt-3 space-y-1">
                    <li>
                        <a href="{{ route('journal.archive', $journal) }}" class="block rounded-md px-3 py-2 text-sm font-medium text-ink/80 transition hover:bg-cream">Arsip edisi</a>
                    </li>
                </ul>

                <p class="mt-4 border-t border-line pt-4 text-xs text-muted">Kontak: {{ $journal->contact_email }}</p>
            </aside>
        </div>
    </div>
</x-layouts.public>