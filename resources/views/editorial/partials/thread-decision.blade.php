{{-- editorial/partials/thread-decision.blade.php -- Keputusan EIC di ruang diskusi (EIC -> author). Param: $made --}}
@php
    $tone = \App\Support\ReviewTimeline::TONES[$made->decision] ?? 'neutral';
    $border = ['ok' => 'border-ok/40', 'info' => 'border-info/40', 'warn' => 'border-warn/40', 'bad' => 'border-bad/40'][$tone] ?? 'border-line-strong';
@endphp
<article x-data="{ open: false }" class="flex" aria-label="Keputusan Editor in Chief">
    <div class="min-w-0 flex-1 overflow-hidden rounded-xl border-2 {{ $border }} bg-white">
        <header class="flex flex-wrap items-center gap-x-2 gap-y-1 bg-sand/70 px-3 py-1.5 text-[0.6875rem]" x-bind:class="open && 'border-b border-line'">
            <span class="text-xs font-bold text-ink">{{ $made->editor->name }}</span>
            <span class="font-semibold text-ink/70">· Editor in Chief</span>
            <span class="text-muted">memutuskan</span>
            <span class="font-bold {{ ['ok' => 'text-ok', 'info' => 'text-info', 'warn' => 'text-warn', 'bad' => 'text-bad'][$tone] ?? 'text-ink/70' }}">Keputusan: {{ \App\Support\AuthorDecisionLetters::LABELS[$made->decision] ?? $made->decision }}</span>
            <span class="ml-auto flex items-center gap-3">
                <time class="text-muted" datetime="{{ $made->decided_at->toIso8601String() }}">{{ \App\Support\Wita::format($made->decided_at) }}</time>
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[0.6875rem] font-semibold text-ink transition hover:bg-white/70">
                    <span x-text="open ? 'Sembunyikan' : 'Lihat detail'">Lihat detail</span>
                    <x-icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" />
                </button>
            </span>
        </header>
        <div x-show="open" x-cloak class="space-y-2 p-3 text-xs">
            <section>
                <h4 class="mb-0.5 flex items-center gap-1 text-[0.625rem] font-bold uppercase tracking-wide text-ink/70"><x-icon name="user" class="h-3 w-3" /> Surat untuk author</h4>
                <p class="whitespace-pre-line text-ink/90">{{ $made->comments_to_author }}</p>
            </section>
            @if ($made->revision?->due_date)
                <p class="flex items-center gap-1.5 text-xs text-ink/80"><x-icon name="calendar" class="h-3 w-3" /> Tenggat revisi: <strong>{{ $made->revision->due_date->translatedFormat('j F Y') }}</strong></p>
            @endif
            <section class="rounded-md border border-warn/25 bg-warn-soft/60 p-2">
                <h4 class="mb-0.5 flex items-center gap-1 text-[0.625rem] font-bold uppercase tracking-wide text-warn"><x-icon name="lock" class="h-3 w-3" /> Catatan internal: tidak terlihat author</h4>
                <p class="whitespace-pre-line text-ink/90">{{ $made->internal_notes ?: '-' }}</p>
            </section>
        </div>
    </div>
</article>
