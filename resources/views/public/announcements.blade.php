<x-layouts.public :title="'Pengumuman · '.$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-page px-page py-10">
        <nav class="mb-6 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">Home</a>
            / <span class="text-ink-soft">Pengumuman</span>
        </nav>

        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl animate-fade-up motion-reduce:animate-none">Announcements</h1>

        @if ($announcements->isEmpty())
            <p class="mt-8 rounded-lg border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">Belum ada pengumuman.</p>
        @else
            <ul class="mt-6 space-y-4">
                @foreach ($announcements as $announcement)
                    <li data-reveal style="--reveal-delay: {{ min($loop->index, 4) * 80 }}ms">
                        <a href="{{ route('journal.announcements.show', [$journal, $announcement]) }}" class="group flex gap-5 overflow-hidden rounded-xl border border-line-strong bg-white transition duration-300 hover:border-gold/60 hover:shadow-card-hover motion-safe:hover:-translate-y-0.5">
                            @if ($announcement->coverUrl())
                                <img src="{{ $announcement->coverUrl() }}" alt="" loading="lazy" class="hidden h-auto w-40 shrink-0 object-cover sm:block">
                            @endif
                            <div class="min-w-0 flex-1 p-panel">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                                    @if ($announcement->is_pinned) <x-badge tone="gold">Tersemat</x-badge> @endif
                                    <time datetime="{{ $announcement->published_at->toIso8601String() }}">{{ \App\Support\Wita::date($announcement->published_at) }}</time>
                                </div>
                                <h2 class="mt-1 text-lg font-bold tracking-tight leading-snug text-ink group-hover:text-gold-dark">{{ $announcement->title }}</h2>
                                <p class="mt-2 line-clamp-3 text-sm text-ink-soft">{{ $announcement->excerpt() }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $announcements->links() }}</div>
        @endif
    </div>
</x-layouts.public>
