<x-layouts.public :title="'Arsip · '.$journal->name">
    <div class="mx-auto max-w-5xl px-6 py-10">
        <nav class="mb-6 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            / <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">{{ $journal->abbreviation ?: $journal->name }}</a>
            / Arsip
        </nav>

        <h1 class="text-2xl font-bold tracking-tight text-ink">Arsip edisi</h1>
        <p class="mt-1 text-sm text-muted">{{ $journal->name }}</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($issues as $issue)
                <a href="{{ route('journal.issue', [$journal, $issue]) }}"
                   class="block rounded-xl border border-line-strong bg-white p-5 transition hover:border-gold">
                    <p class="text-base font-bold text-ink">{{ $issue->label() }}</p>
                    @if ($issue->title)
                        <p class="mt-1 text-sm text-ink/80">{{ $issue->title }}</p>
                    @endif
                    <p class="mt-3 text-xs text-muted">
                        {{ $counts[$issue->id] ?? 0 }} artikel
                        @if ($issue->published_at)
                            · Terbit {{ \App\Support\Wita::date($issue->published_at, 'd M Y') }}
                        @endif
                    </p>
                </a>
            @empty
                <div class="col-span-full rounded-xl border border-line-strong bg-white px-6 py-10 text-center text-sm text-muted">
                    Belum ada edisi yang diterbitkan.
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $issues->links() }}</div>
    </div>
</x-layouts.public>
