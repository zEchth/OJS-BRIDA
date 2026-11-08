<x-layouts.public :title="$issue->label().' · '.$journal->name">
    <div class="mx-auto max-w-5xl px-6 py-10">
        <nav class="mb-6 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            / <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">{{ $journal->abbreviation ?: $journal->name }}</a>
            / <a href="{{ route('journal.archive', $journal) }}" class="hover:text-ink">Arsip</a>
            / {{ $issue->label() }}
        </nav>

        <h1 class="text-2xl font-bold tracking-tight text-ink">{{ $issue->label() }}</h1>
        @if ($issue->title)
            <p class="mt-1 text-base text-ink/80">{{ $issue->title }}</p>
        @endif
        <p class="mt-1 text-sm text-muted">
            {{ $journal->name }}
            @if ($issue->published_at) · Terbit {{ \App\Support\Wita::date($issue->published_at, 'd M Y') }} @endif
        </p>

        <div class="mt-6 space-y-3">
            @forelse ($articles as $item)
                <x-article-card :submission="$item->submission"
                                :pages="$item->page_start ? 'Hlm. '.$item->page_start.($item->page_end ? '–'.$item->page_end : '') : null" />
            @empty
                <div class="rounded-xl border border-line-strong bg-white px-6 py-10 text-center text-sm text-muted">
                    Edisi ini belum memuat artikel.
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.public>
