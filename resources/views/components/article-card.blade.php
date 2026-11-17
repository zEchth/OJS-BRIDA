{{-- Kartu artikel terbit untuk halaman publik. $showJournal menampilkan nama jurnal dan edisi (beranda portal); $inJournal memakai gaya di dalam halaman jurnal. --}}
@props(['submission', 'showJournal' => false, 'pages' => null, 'inJournal' => false])

@php
    $issue = $submission->issueArticle?->issue;
    $authors = $submission->contributors->pluck('author_name')->filter()->implode(', ');
@endphp

@if ($inJournal)
    <article class="rounded-xl border border-line bg-cream/60 p-4">
        <h3 class="text-sm font-bold uppercase leading-snug text-navy">
            <a href="{{ route('journal.article', [$submission->journal, $submission->id]) }}" class="hover:underline">{{ $submission->title }}</a>
        </h3>

        @if ($authors !== '')
            <p class="mt-2 text-[0.8125rem] text-ink/80">{{ $authors }}</p>
        @endif

        @if ($submission->metadata?->doi)
            <p class="mt-2 text-xs text-ink/80"><span class="font-bold">DOI:</span> <span class="text-info">{{ $submission->metadata->doi }}</span></p>
        @endif

        @foreach ($submission->publicGalleys as $galley)
            <a href="{{ route('journal.article.download', [$submission->journal, $submission->id, $galley->id]) }}"
               class="mr-2 mt-3 inline-block rounded-md bg-bad px-4 py-1.5 text-xs font-bold text-white transition hover:opacity-90">{{ $galley->label ?: 'PDF' }}</a>
        @endforeach
        <a href="{{ route('journal.article', [$submission->journal, $submission->id]) }}#kutip"
           class="mt-3 inline-block rounded-md border border-line-strong bg-white px-4 py-1.5 text-xs font-bold text-navy transition hover:border-gold">Kutip</a>

        @if ($pages)
            <p class="mt-3 text-right text-xs text-muted">{{ $pages }}</p>
        @endif
    </article>
@else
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

        <h3 class="mt-1.5 text-base font-bold leading-snug text-ink">
            <a href="{{ route('journal.article', [$submission->journal, $submission->id]) }}" class="hover:underline">{{ $submission->title }}</a>
        </h3>

        @if ($authors !== '')
            <p class="mt-1 text-[0.8125rem] text-ink/80">{{ $authors }}</p>
        @endif

        @if ($showJournal && $issue)
            <p class="mt-0.5 text-[0.8125rem] text-info">
                <a href="{{ route('journal.issue', ['journal' => $submission->journal->slug, 'issue' => $issue->id]) }}" class="hover:underline">{{ $issue->label() }}</a>
            </p>
        @endif

        @if ($submission->abstract)
            <p class="mt-2 line-clamp-2 text-[0.8125rem] leading-relaxed text-ink/70">{{ str($submission->abstract)->limit(240) }}</p>
        @endif

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted">{{ $submission->metadata?->doi ? 'DOI: '.$submission->metadata->doi : 'DOI belum tersedia' }}</p>

            <div class="flex flex-wrap gap-2 text-xs font-bold">
                @foreach ($submission->publicGalleys as $galley)
                    <a href="{{ route('journal.article.download', [$submission->journal, $submission->id, $galley->id]) }}"
                       class="rounded-md border border-line-strong bg-white px-4 py-2 text-navy transition hover:border-gold">Unduh {{ $galley->label ?: 'PDF' }}</a>
                @endforeach
                <a href="{{ route('journal.article', [$submission->journal, $submission->id]) }}#kutip"
                   class="rounded-md border border-line-strong bg-white px-4 py-2 text-navy transition hover:border-gold">Kutip</a>
            </div>
        </div>
    </article>
@endif
