@php
    $meta = $submission->metadata;
    $keywords = collect(explode(',', (string) $meta?->keywords))->map(fn ($k) => trim($k))->filter();
    $licenseName = \App\Support\ArticleOptions::licenses()[$meta?->license_url] ?? null;
    $doiUrl = $meta?->doi ? 'https://doi.org/'.$meta->doi : null;
    $pageRange = $pages?->page_start ? $pages->page_start.($pages->page_end ? '–'.$pages->page_end : '') : null;
@endphp

<x-layouts.public :title="$submission->title.' · '.$journal->name" :journal="$journal">
    @push('head')
        @include('public.article-meta')
    @endpush

    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-5xl px-6 py-10">
        <nav class="mb-6 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Beranda</a>
            / <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">{{ $journal->abbreviation ?: $journal->name }}</a>
            @if ($issue)
                / <a href="{{ route('journal.issue', [$journal, $issue]) }}" class="hover:text-ink">{{ $issue->label() }}</a>
            @endif
            / Artikel
        </nav>

        <div class="grid gap-6 lg:grid-cols-3">
            <article class="min-w-0 rounded-xl border border-line-strong bg-white p-6 sm:p-8 lg:col-span-2">
                <h1 class="text-2xl font-bold leading-snug tracking-tight text-navy">{{ $submission->title }}</h1>
                @if ($submission->subtitle)
                    <p class="mt-1 text-base text-ink/80">{{ $submission->subtitle }}</p>
                @endif

                <ul class="mt-4 space-y-1">
                    @foreach ($submission->contributors as $author)
                        <li class="text-sm text-ink">
                            <span class="font-semibold">{{ $author->author_name }}</span>
                            @if ($author->affiliation)
                                <span class="text-muted">· {{ $author->affiliation }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($submission->publicGalleys->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($submission->publicGalleys as $galley)
                            <a href="{{ route('journal.article.download', [$journal, $submission->id, $galley->id]) }}"
                               class="rounded-md bg-bad px-5 py-2 text-sm font-bold text-white transition hover:opacity-90">Unduh {{ $galley->label ?: 'PDF' }}</a>
                        @endforeach
                    </div>
                @endif

                <section id="kutip" class="mt-6 rounded-xl border border-line bg-cream/60 p-4"
                         x-data="{ copied: false, copy() { navigator.clipboard?.writeText(this.$refs.apa.innerText).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-ink">Kutip artikel ini</h2>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <button type="button" @click="copy()" class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-navy transition hover:border-gold">
                                <span x-show="! copied">Salin APA</span><span x-show="copied" x-cloak>Tersalin</span>
                            </button>
                            <a href="{{ route('journal.article.cite', [$journal, $submission->id, 'bibtex']) }}" class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-navy transition hover:border-gold">BibTeX</a>
                            <a href="{{ route('journal.article.cite', [$journal, $submission->id, 'ris']) }}" class="rounded-md border border-line-strong bg-white px-3 py-1.5 text-navy transition hover:border-gold">RIS</a>
                        </div>
                    </div>
                    <p x-ref="apa" class="mt-3 break-words text-sm leading-relaxed text-ink/90">{{ $apa }}</p>
                </section>

                @if ($submission->abstract)
                    <h2 class="mt-8 text-lg font-bold text-ink">Abstrak</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink/90">{{ $submission->abstract }}</p>
                @endif

                @if ($keywords->isNotEmpty())
                    <h2 class="mt-6 text-lg font-bold text-ink">Kata kunci</h2>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($keywords as $keyword)
                            <span class="rounded-full bg-cream px-3 py-1 text-xs font-semibold text-navy">{{ $keyword }}</span>
                        @endforeach
                    </div>
                @endif

                @if (filled($meta?->references_text))
                    <h2 class="mt-8 text-lg font-bold text-ink">Daftar pustaka</h2>
                    <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink/90">{{ $meta->references_text }}</div>
                @endif
            </article>

            <div class="space-y-4">
                <section class="rounded-xl border border-line-strong bg-white p-5 text-sm">
                    <h2 class="text-lg font-bold text-navy">Detail artikel</h2>
                    <dl class="mt-3 space-y-3">
                        @if ($issue)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Edisi</dt>
                                <dd><a href="{{ route('journal.issue', [$journal, $issue]) }}" class="font-semibold text-info hover:underline">{{ $issue->label() }}</a></dd>
                            </div>
                        @endif
                        @if ($pageRange)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Halaman</dt>
                                <dd>{{ $pageRange }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Diterbitkan</dt>
                            <dd>{{ \App\Support\Wita::date($submission->published_at, 'd M Y') }}</dd>
                        </div>
                        @if ($doiUrl)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">DOI</dt>
                                <dd class="break-all"><a href="{{ $doiUrl }}" rel="noopener" class="text-info hover:underline">{{ $doiUrl }}</a></dd>
                            </div>
                        @endif
                        @if ($licenseName)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Lisensi</dt>
                                <dd><a href="{{ $meta->license_url }}" rel="noopener license" class="text-info hover:underline">{{ $licenseName }}</a></dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <x-journal-sidebar :journal="$journal" />
            </div>
        </div>
    </div>
</x-layouts.public>
