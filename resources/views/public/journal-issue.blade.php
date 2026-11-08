<x-layouts.public :title="$issue->label().' · '.$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-5xl px-6 py-10">
        <nav class="mb-6 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            / <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">{{ $journal->abbreviation ?: $journal->name }}</a>
            / <a href="{{ route('journal.archive', $journal) }}" class="hover:text-ink">Arsip</a>
            / {{ $issue->label() }}
        </nav>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="min-w-0 rounded-xl border border-line-strong bg-white p-5 sm:p-6 lg:col-span-2">
                <div class="flex items-start gap-5">
                    <x-issue-cover :issue="$issue" :journal="$journal" size="md" />
                    <div>
                        <h1 class="text-lg font-bold text-info">{{ $issue->label() }}</h1>
                        @if ($issue->title)
                            <p class="mt-1 text-sm text-ink/80">{{ $issue->title }}</p>
                        @endif
                        @if ($issue->published_at)
                            <p class="mt-2 text-sm text-ink/80"><span class="font-bold text-navy">Published:</span> {{ \App\Support\Wita::date($issue->published_at, 'Y-m-d') }}</p>
                        @endif
                    </div>
                </div>

                <span class="mt-5 inline-block rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white">Artikel</span>

                <div class="mt-3 space-y-3">
                    @forelse ($articles as $item)
                        <x-article-card :submission="$item->submission" in-journal
                                        :pages="$item->page_start ? $item->page_start.($item->page_end ? '–'.$item->page_end : '') : null" />
                    @empty
                        <p class="rounded-lg border border-dashed border-line-strong px-4 py-8 text-center text-sm text-muted">Edisi ini belum memuat artikel.</p>
                    @endforelse
                </div>
            </section>

            <x-journal-sidebar :journal="$journal" />
        </div>
    </div>
</x-layouts.public>
