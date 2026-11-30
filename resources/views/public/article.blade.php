@php
    $meta = $submission->metadata;
    $licenseName = \App\Support\ArticleOptions::licenses()[$meta?->license_url] ?? null;
    $copyrightNotice = $submission->copyrightNotice();
    $doiUrl = $meta?->doi ? 'https://doi.org/'.$meta->doi : null;
    $pageRange = $pages?->page_start ? $pages->page_start.($pages->page_end ? '–'.$pages->page_end : '') : null;
@endphp

<x-layouts.public :title="$submission->title.' · '.$journal->name" :journal="$journal">
    @push('head')
        @include('public.article-meta')
    @endpush

    <x-journal-banner :journal="$journal" />

    <div class="mx-auto max-w-page px-page py-10">
        <nav class="mb-6 text-sm text-muted" aria-label="Breadcrumb">
            <a href="{{ route('journal.home', $journal) }}" class="hover:text-ink">Home</a>
            @if ($issue)
                / <a href="{{ route('journal.archive', $journal) }}" class="hover:text-ink">Arsip</a>
                / <a href="{{ route('journal.issue', [$journal, $issue]) }}" class="hover:text-ink">{{ $issue->label() }}</a>
            @endif
            / <span class="text-ink-soft">Artikel</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="min-w-0 space-y-8 lg:col-span-2">
                <article class="border-t-4 border-maroon">
                    @if ($issue)
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-dashed border-line-strong px-1 py-4">
                            <a href="{{ route('journal.issue', [$journal, $issue]) }}" class="text-sm font-bold text-maroon hover:underline">{{ $issue->label() }}</a>
                        </div>
                    @endif

                    <div class="mt-6 flex flex-col gap-6 sm:flex-row">
                        {{-- Sampul edisi artikel ini bila ada, kalau tidak sampul jurnal --}}
                        @php
                            $issueCoverUrl = $issue?->coverUrl($journal);
                            $coverUrl      = $issueCoverUrl ?? $journal->coverUrl();
                        @endphp
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="Sampul {{ $journal->name }}{{ $issueCoverUrl ? ' '.$issue->label() : '' }}" class="hidden h-auto w-44 shrink-0 self-start object-contain shadow-cover sm:block">
                        @else
                            <x-journal-cover :journal="$journal" size="lg" class="hidden sm:flex" />
                        @endif
                        <div class="min-w-0 flex-1">
                            <h1 class="text-2xl font-bold leading-snug tracking-tight text-ink sm:text-3xl">{{ $submission->title }}</h1>
                            @if ($submission->subtitle)
                                <p class="mt-1 text-base text-ink-soft">{{ $submission->subtitle }}</p>
                            @endif

                            <p class="mt-4 text-sm font-semibold text-ink">
                                @foreach ($submission->contributors as $author)
                                    <span>{{ $author->author_name }}</span>@if (! $loop->last), @endif
                                @endforeach
                            </p>

                            <dl class="mt-4 space-y-1 text-sm">
                                @if ($doiUrl)
                                    <div class="break-all"><dt class="inline font-bold text-ink">DOI:</dt> <dd class="inline"><a href="{{ $doiUrl }}" rel="noopener" class="text-info hover:underline">{{ $meta->doi }}</a></dd></div>
                                @endif
                                <div><dt class="inline font-bold text-ink">Diterbitkan:</dt> <dd class="inline text-ink">{{ \App\Support\Wita::date($submission->published_at, 'Y-m-d') }}</dd></div>
                                @if ($pageRange)
                                    <div><dt class="inline font-bold text-ink">Halaman:</dt> <dd class="inline text-ink">{{ $pageRange }}</dd></div>
                                @endif
                            </dl>

                            @if ($submission->publicGalleys->isNotEmpty())
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach ($submission->publicGalleys as $galley)
                                        <x-button variant="outline" size="sm" :href="route('journal.article.download', [$journal, $submission->id, $galley->id])">
                                            <x-icon name="file-text" class="size-4" /> {{ $galley->label ?: 'PDF' }}
                                        </x-button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </article>

                @php
                    $countries = \App\Support\Countries::all();
                    $biographies = $submission->contributors->filter(fn ($author) => filled($author->affiliation) || isset($countries[$author->country]));
                    $hasTabs = $submission->abstract || filled($meta?->references_text) || $biographies->isNotEmpty() || $licenseName;
                    $firstTab = $submission->abstract ? 'abstrak' : (filled($meta?->references_text) ? 'referensi' : ($biographies->isNotEmpty() ? 'biografi' : 'lisensi'));
                @endphp
                @if ($hasTabs)
                    <section x-data="{ tab: '{{ $firstTab }}' }">
                        <div role="tablist" class="flex flex-wrap overflow-hidden rounded-t-xl border border-b-0 border-line-strong bg-white">
                            @if ($submission->abstract)
                                <button type="button" role="tab" @click="tab = 'abstrak'" :aria-selected="tab === 'abstrak'"
                                        :class="tab === 'abstrak' ? 'bg-maroon text-white' : 'text-ink-soft hover:bg-maroon-soft hover:text-maroon'"
                                        class="px-5 py-3 text-sm font-bold transition">Abstrak</button>
                            @endif
                            @if (filled($meta?->references_text))
                                <button type="button" role="tab" @click="tab = 'referensi'" :aria-selected="tab === 'referensi'"
                                        :class="tab === 'referensi' ? 'bg-maroon text-white' : 'text-ink-soft hover:bg-maroon-soft hover:text-maroon'"
                                        class="px-5 py-3 text-sm font-bold transition">Referensi</button>
                            @endif
                            @if ($biographies->isNotEmpty())
                                <button type="button" role="tab" @click="tab = 'biografi'" :aria-selected="tab === 'biografi'"
                                        :class="tab === 'biografi' ? 'bg-maroon text-white' : 'text-ink-soft hover:bg-maroon-soft hover:text-maroon'"
                                        class="px-5 py-3 text-sm font-bold transition">Biografi penulis</button>
                            @endif
                            @if ($licenseName)
                                <button type="button" role="tab" @click="tab = 'lisensi'" :aria-selected="tab === 'lisensi'"
                                        :class="tab === 'lisensi' ? 'bg-maroon text-white' : 'text-ink-soft hover:bg-maroon-soft hover:text-maroon'"
                                        class="px-5 py-3 text-sm font-bold transition">Lisensi</button>
                            @endif
                        </div>

                        <div class="rounded-b-xl border border-t-0 border-l-8 border-line-strong border-l-maroon bg-white p-6 sm:p-8">
                            @if ($submission->abstract)
                                <div x-show="tab === 'abstrak'" role="tabpanel" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1">
                                    <h2 class="text-xl font-bold tracking-tight text-ink">Abstrak</h2>
                                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $submission->abstract }}</p>
                                </div>
                            @endif
                            @if (filled($meta?->references_text))
                                <div x-show="tab === 'referensi'" @if ($submission->abstract) x-cloak @endif role="tabpanel" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1">
                                    <h2 class="text-xl font-bold tracking-tight text-ink">Daftar pustaka</h2>
                                    <div class="mt-3 whitespace-pre-line break-words text-sm leading-loose text-ink">{{ \App\Support\ReferenceList::linked($meta->references_text) }}</div>
                                </div>
                            @endif
                            @if ($biographies->isNotEmpty())
                                <div x-show="tab === 'biografi'" x-cloak role="tabpanel" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1">
                                    <h2 class="text-xl font-bold tracking-tight text-ink">Biografi penulis</h2>
                                    <ul class="mt-3 space-y-4 text-sm">
                                        @foreach ($submission->contributors as $author)
                                            <li>
                                                <p><span class="font-bold text-ink">{{ $author->author_name }}</span>@if ($author->affiliation)<span class="text-ink-soft">, {{ $author->affiliation }}</span>@endif</p>
                                                @if (isset($countries[$author->country]))
                                                    <p class="mt-0.5 text-ink-soft">Asal penulis: {{ $countries[$author->country] }}</p>
                                                @endif
                                                @if ($author->orcid)
                                                    <p class="mt-0.5"><a href="https://orcid.org/{{ $author->orcid }}" rel="noopener" class="text-info hover:underline">ORCID {{ $author->orcid }}</a></p>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if ($licenseName)
                                <div x-show="tab === 'lisensi'" x-cloak role="tabpanel" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-1">
                                    <h2 class="text-xl font-bold tracking-tight text-ink">Lisensi</h2>
                                    @if ($copyrightNotice)
                                        <p class="mt-3 text-sm text-ink">{{ $copyrightNotice }}</p>
                                    @endif
                                    <p class="mt-3 text-sm">Artikel ini diterbitkan di bawah lisensi <a href="{{ $meta->license_url }}" rel="noopener license" class="font-semibold text-info hover:underline">{{ $licenseName }}</a>.</p>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                <section id="kutip" data-reveal class="rounded-xl border border-l-8 border-line-strong border-l-maroon bg-white p-6 sm:p-8"
                         x-data="{ copied: false, copy() { navigator.clipboard?.writeText(this.$refs.apa.innerText).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }">
                    <h2 class="text-xl font-bold tracking-tight text-ink">Kutip</h2>
                    <p x-ref="apa" class="mt-3 break-words text-sm leading-relaxed text-ink">{{ $apa }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <x-button type="button" variant="outline" size="sm" @click="copy()">
                            <span x-show="! copied">Salin APA</span><span x-show="copied" x-cloak>Tersalin</span>
                        </x-button>
                        <x-button variant="outline" size="sm" :href="route('journal.article.cite', [$journal, $submission->id, 'bibtex'])">BibTeX</x-button>
                        <x-button variant="outline" size="sm" :href="route('journal.article.cite', [$journal, $submission->id, 'ris'])">RIS</x-button>
                    </div>
                </section>

                @if ($similar->isNotEmpty())
                    <section data-reveal>
                        <h2 class="text-xl font-bold tracking-tight text-ink">Artikel terkait</h2>
                        <ul class="mt-4 list-disc space-y-3 pl-5 text-sm leading-relaxed text-ink marker:text-maroon">
                            @foreach ($similar as $related)
                                <li>
                                    {{ $related->contributors->pluck('author_name')->filter()->implode(', ') }},
                                    <a href="{{ route('journal.article', [$journal, $related->id]) }}" class="font-semibold text-info hover:underline">{{ $related->title }}</a>
                                    @if ($related->issueArticle?->issue)
                                        <span class="text-muted">· {{ $related->issueArticle->issue->label() }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <div class="space-y-4">
                @if ($keywords->isNotEmpty())
                    <section class="rounded-xl border border-line-strong bg-white p-5" data-reveal>
                        <h2 class="border-b-2 border-maroon pb-2 text-lg font-bold tracking-tight text-ink">Kata kunci</h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($keywords as $keyword)
                                <a href="{{ route('portal', ['type' => 'artikel', 'q' => $keyword, 'jurnal' => $journal->slug]) }}"
                                   class="rounded-full bg-maroon-soft px-3 py-1 text-xs font-semibold text-maroon transition hover:bg-maroon hover:text-white">{{ $keyword }}</a>
                            @endforeach
                        </div>
                    </section>
                @endif

                <x-journal-sidebar :journal="$journal" />
            </div>
        </div>
    </div>
</x-layouts.public>
