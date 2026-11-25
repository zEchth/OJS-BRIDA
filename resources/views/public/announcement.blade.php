<x-layouts.public :title="$announcement->title.' · '.$journal->name" :journal="$journal">
    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-6xl px-page py-10">
        <nav class="mb-6 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">Home</a>
            / <a href="{{ route('journal.announcements.index', $journal) }}" class="hover:text-ink">Pengumuman</a>
            / <span class="text-ink-soft">{{ \Illuminate\Support\Str::limit($announcement->title, 60) }}</span>
        </nav>

        <article class="overflow-hidden rounded-xl border border-line-strong bg-white">
            @if ($announcement->coverUrl())
                <img src="{{ $announcement->coverUrl() }}" alt="" class="max-h-96 w-full object-cover">
            @endif
            <div class="p-panel sm:p-8">
                <p class="text-xs text-muted">
                    <time datetime="{{ $announcement->published_at->toIso8601String() }}">{{ \App\Support\Wita::date($announcement->published_at) }}</time>
                </p>
                <h1 class="mt-2 text-2xl font-bold leading-snug tracking-tight text-ink sm:text-3xl">{{ $announcement->title }}</h1>

                {{-- $html sudah dibersihkan oleh RichText, aman ditampilkan --}}
                <div class="rich-content mt-6">{!! $html !!}</div>
            </div>
        </article>
    </div>
</x-layouts.public>
