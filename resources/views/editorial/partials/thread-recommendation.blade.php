{{-- editorial/partials/thread-recommendation.blade.php -- Rekomendasi Section Editor di ruang diskusi (SE -> EIC). Param: $sent --}}
<article x-data="{ open: false }" class="flex" aria-label="Rekomendasi Section Editor">
    <div class="min-w-0 flex-1 overflow-hidden rounded-lg border border-line-strong bg-white">
        <header class="flex flex-wrap items-center gap-x-2.5 gap-y-1 px-4 py-2.5 text-sm" x-bind:class="open && 'border-b border-line'">
            <span class="font-semibold text-ink">{{ $sent->sectionEditor?->name ?? 'Section Editor' }}</span>
            <span class="font-semibold text-ink-soft">· Section Editor</span>
            <span class="text-muted">merekomendasikan ke EIC</span>
            <span class="font-bold {{ ['ok' => 'text-ok', 'info' => 'text-info', 'warn' => 'text-warn', 'bad' => 'text-bad'][\App\Support\ReviewTimeline::TONES[$sent->recommendation] ?? 'neutral'] ?? 'text-ink-soft' }}">{{ \App\Support\ReviewTimeline::RECOMMENDATION_LABELS[$sent->recommendation] ?? $sent->recommendation }}</span>
            <span class="ml-auto flex items-center gap-3">
                <time class="text-xs text-muted" datetime="{{ $sent->created_at->toIso8601String() }}">{{ \App\Support\Wita::format($sent->created_at) }}</time>
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-semibold text-ink transition hover:bg-white/70">
                    <span x-text="open ? 'Sembunyikan' : 'Lihat detail'">Lihat detail</span>
                    <x-icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" />
                </button>
            </span>
        </header>
        <p x-show="open" x-cloak class="whitespace-pre-line p-3 text-sm text-ink">{{ $sent->comments_to_eic ?: 'Tanpa komentar.' }}</p>
    </div>
</article>
