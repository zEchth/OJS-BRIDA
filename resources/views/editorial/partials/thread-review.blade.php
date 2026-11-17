{{-- editorial/partials/thread-review.blade.php -- Satu review reviewer di ruang diskusi (reviewer -> editor). Param: $review --}}
@php $tone = \App\Support\ReviewTimeline::TONES[$review->recommendation] ?? 'neutral'; @endphp
<article x-data="{ open: false }" class="flex" aria-label="Review dari {{ $review->reviewer->name }}">
    <div class="min-w-0 flex-1 overflow-hidden rounded-xl border border-line-strong bg-white">
        <header class="flex flex-wrap items-center gap-x-2 gap-y-1 bg-sand/70 px-3 py-1.5 text-xs" x-bind:class="open && 'border-b border-line'">
            <span class="text-sm font-bold text-ink">{{ $review->reviewer->name }}</span>
            <span class="font-semibold text-ink/70">· Reviewer</span>
            <span class="text-muted">menulis review</span>
            @if ($review->recommendation)
                <span class="font-bold {{ ['ok' => 'text-ok', 'info' => 'text-info', 'warn' => 'text-warn', 'bad' => 'text-bad'][$tone] ?? 'text-ink/70' }}">{{ $review->recommendationLabel() }}</span>
            @endif
            <span class="ml-auto flex items-center gap-3">
                <time class="text-muted" datetime="{{ $review->submitted_at->toIso8601String() }}">{{ \App\Support\Wita::format($review->submitted_at) }}</time>
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-semibold text-ink transition hover:bg-white/70">
                    <span x-text="open ? 'Sembunyikan' : 'Lihat detail'">Lihat detail</span>
                    <x-icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" />
                </button>
            </span>
        </header>

        <div x-show="open" x-cloak class="space-y-2 p-3 text-sm">
            <section>
                <h4 class="mb-0.5 flex items-center gap-1 text-[0.6875rem] font-bold uppercase tracking-wide text-ink/70"><x-icon name="user" class="h-3 w-3" /> Komentar untuk author</h4>
                <p class="whitespace-pre-line text-ink/90">{{ $review->comments_to_author ?: '-' }}</p>
            </section>

            <section class="rounded-md border border-warn/25 p-2">
                <h4 class="mb-0.5 flex items-center gap-1 text-[0.6875rem] font-bold uppercase tracking-wide text-warn"><x-icon name="lock" class="h-3 w-3" /> Rahasia: hanya untuk editor</h4>
                <p class="whitespace-pre-line text-ink/90">{{ $review->comments_to_editor ?: '-' }}</p>
            </section>

            @if ($review->currentFiles()->isNotEmpty())
                <section class="border-t border-line pt-3">
                    <h4 class="mb-0.5 flex items-center gap-1 text-[0.6875rem] font-bold uppercase tracking-wide text-ink/70"><x-icon name="paperclip" class="h-3 w-3" /> Lampiran</h4>
                    <ul class="space-y-1.5">
                        @foreach ($review->currentFiles() as $attachment)
                            @php
                                $attachmentUrl  = route($reviewFileRoute, [$journal, $submission, $review, $attachment]);
                                $attachmentSize = ($attachment->file_size ?? 0) >= 1048576
                                    ? number_format($attachment->file_size / 1048576, 1, ',', '.').' MB'
                                    : number_format(max($attachment->file_size ?? 0, 1024) / 1024, 0, ',', '.').' KB';
                            @endphp
                            <li class="flex items-center gap-2.5 rounded-lg border border-l-4 border-line-strong border-l-info bg-white px-2.5 py-1.5">
                                <span class="min-w-0 flex-1">
                                    <a href="{{ $attachmentUrl }}" class="block truncate text-sm font-semibold text-ink underline decoration-gold underline-offset-2">{{ $attachment->file_name }}</a>
                                    <span class="block text-xs text-muted">Lampiran review</span>
                                </span>
                                <span class="shrink-0 text-xs text-muted">{{ $attachmentSize }}</span>
                                <a href="{{ $attachmentUrl }}" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-line-strong text-ink transition hover:bg-sand" title="Unduh {{ $attachment->file_name }}" aria-label="Unduh {{ $attachment->file_name }}"><x-icon name="download" class="h-4 w-4" /></a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($review->revisions->count() > 1)
                @include('editorial.partials.review-versions', ['revisions' => $review->revisions])
            @endif
        </div>
    </div>
</article>
