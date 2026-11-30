<x-layouts.public :title="'Arsip · '.$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-page px-page py-10">
        <nav class="mb-6 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">Home</a>
            / <span class="text-ink-soft">Arsip</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="min-w-0 space-y-6 lg:col-span-2">
                <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl animate-fade-up motion-reduce:animate-none">Arsip edisi</h1>

                @forelse ($issues->getCollection()->chunk(4) as $row)
                    <section class="grid grid-cols-2 gap-5 rounded-xl border border-line-strong bg-white p-5 sm:grid-cols-4" data-reveal style="--reveal-delay: {{ min($loop->index, 3) * 90 }}ms">
                        @foreach ($row as $issue)
                            <a href="{{ route('journal.issue', [$journal, $issue]) }}" class="group block">
                                <x-issue-cover :issue="$issue" :journal="$journal" size="sm" class="transition duration-300 motion-safe:group-hover:-translate-y-1 group-hover:shadow-cover-hover" />
                                <p class="mt-3 text-sm font-bold text-maroon group-hover:underline">{{ $issue->label() }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $counts[$issue->id] ?? 0 }} artikel</p>
                            </a>
                        @endforeach
                    </section>
                @empty
                    <div class="rounded-xl border border-line-strong bg-white px-6 py-10 text-center text-sm text-muted">
                        Belum ada edisi yang diterbitkan.
                    </div>
                @endforelse

                <div>{{ $issues->links() }}</div>
            </div>

            <x-journal-sidebar :journal="$journal" />
        </div>
    </div>
</x-layouts.public>
