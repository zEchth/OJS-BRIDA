{{-- Kartu artikel terbit untuk halaman publik. $showJournal menampilkan nama jurnal dan edisi (beranda portal). --}}
@props(['submission', 'showJournal' => false, 'pages' => null])

@php
    $issue = $submission->issueArticle?->issue;
    $authors = $submission->contributors->pluck('author_name')->filter()->implode(', ');
@endphp

<article class="rounded-lg border border-line-strong bg-white px-4 py-3.5 sm:px-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        @if ($showJournal)
            <a href="{{ route('journal.home', ['journal' => $submission->journal->slug]) }}" class="text-xs font-semibold text-gold hover:text-gold-dark">
                {{ $submission->journal->name }}
            </a>
        @else
            <span></span>
        @endif
        <span class="text-xs text-muted">
            Diterbitkan {{ \App\Support\Wita::date($submission->published_at, 'd M Y') }}
        </span>
    </div>

    <h3 class="mt-1.5 text-base font-bold leading-snug text-ink">{{ $submission->title }}</h3>

    @if ($authors !== '')
        <p class="mt-1 text-[13px] text-ink/80">{{ $authors }}</p>
    @endif

    @if ($showJournal && $issue)
        <p class="mt-0.5 text-[13px] text-info">
            <a href="{{ route('journal.issue', ['journal' => $submission->journal->slug, 'issue' => $issue->id]) }}" class="hover:underline">{{ $issue->label() }}</a>
        </p>
    @endif

    @if ($pages)
        <p class="mt-0.5 text-xs text-muted">{{ $pages }}</p>
    @endif

    @if ($submission->abstract)
        <p class="mt-2 line-clamp-2 text-[13px] leading-relaxed text-ink/70">{{ str($submission->abstract)->limit(240) }}</p>
    @endif

    @if ($submission->metadata?->doi)
        <p class="mt-2 text-xs text-muted">DOI: {{ $submission->metadata->doi }}</p>
    @endif
</article>
