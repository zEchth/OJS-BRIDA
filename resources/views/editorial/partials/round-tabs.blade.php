{{-- editorial/partials/round-tabs.blade.php
     Proses review dengan tab per ronde. Isi tiap tab (reviewer, ruang diskusi, revisi author) mengikuti ronde yang aktif.
     Butuh: $rounds (ReviewTimeline::build), $canManage, $reviewerQuery, $reviewerHits. --}}
@php
    $hasRounds   = $rounds->isNotEmpty();
    $activeRound = $hasRounds ? $rounds->firstWhere('isCurrent', true)['round']->round_number : 1;
@endphp
<section id="proses-review" class="mb-6" aria-label="Proses review"
         x-data="{
             tab: {{ $activeRound }},
             init() {
                 const hit = location.hash.match(/^#ronde-(\d+)$/);
                 if (hit && document.getElementById('ronde-panel-' + hit[1])) { this.tab = Number(hit[1]); }
             },
             fromHash() {
                 const hit = location.hash.match(/^#ronde-(\d+)$/);
                 if (hit && document.getElementById('ronde-panel-' + hit[1])) { this.tab = Number(hit[1]); this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
             },
             pick(n) { this.tab = n; history.replaceState(null, '', '#ronde-' + n); },
             reveal(n, target) { this.pick(n); this.$nextTick(() => document.getElementById(target)?.scrollIntoView({ behavior: 'smooth', block: 'start' })); },
         }" x-on:hashchange.window="fromHash()" x-on:reveal-in-round.window="reveal($event.detail.round, $event.detail.target)">

    <div role="tablist" aria-label="Ronde review" class="mb-4 flex gap-1 overflow-x-auto overflow-y-hidden border-b border-line-strong">
        @forelse ($rounds as $item)
            @php $n = $item['round']->round_number; $done = $item['reviews']->where('status', 'completed')->count(); @endphp
            <button type="button" role="tab" id="ronde-tab-{{ $n }}" aria-controls="ronde-panel-{{ $n }}"
                    x-on:click="pick({{ $n }})" x-bind:aria-selected="tab === {{ $n }}"
                    x-bind:class="tab === {{ $n }} ? 'border-gold text-ink bg-white' : 'border-transparent text-muted hover:text-ink'"
                    class="flex items-center gap-2 whitespace-nowrap rounded-t-lg border-b-2 px-3 py-2 text-xs font-semibold transition">
                <x-icon :name="$item['round']->isOpen() ? 'refresh-cw' : 'check-circle'" class="h-3 w-3" />
                Ronde {{ $n }}
                @if ($item['round']->isOpen())
                    <span class="rounded-full bg-gold-soft px-1.5 py-0.5 text-3xs font-bold uppercase tracking-wide text-gold-dark">Berjalan</span>
                @endif
                <span class="rounded-full bg-sand px-1.5 py-0.5 text-3xs font-bold text-ink-soft" title="Review masuk dari reviewer yang diundang">{{ $done }}/{{ $item['reviews']->count() }}</span>
            </button>
        @empty
            <button type="button" role="tab" aria-selected="true" class="flex items-center gap-2 rounded-t-lg border-b-2 border-gold bg-white px-3 py-2 text-xs font-semibold text-ink">
                <x-icon name="refresh-cw" class="h-3 w-3" /> Ronde 1 <span class="rounded-full bg-sand px-1.5 py-0.5 text-3xs font-bold uppercase tracking-wide text-ink-soft">Belum dimulai</span>
            </button>
        @endforelse
    </div>

    @forelse ($rounds as $item)
        @php $round = $item['round']; $n = $round->round_number; @endphp
        <div role="tabpanel" id="ronde-panel-{{ $n }}" aria-labelledby="ronde-tab-{{ $n }}" x-show="tab === {{ $n }}" x-cloak class="space-y-6">

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-xl border border-line-strong bg-sand/60 px-4 py-3 text-sm text-ink-soft">
                <h3 class="text-sm font-bold text-ink">Ronde {{ $n }}{{ $item['round']->isOpen() ? ' (berjalan)' : '' }}</h3>
                <span class="flex items-center gap-1"><x-icon name="calendar" class="h-3.5 w-3.5" /> Dimulai {{ \App\Support\Wita::format($round->started_at) ?? '-' }}</span>
                @if ($round->closed_at)
                    <span class="ml-auto flex items-center gap-1"><x-icon name="check" class="h-3.5 w-3.5" /> Ditutup {{ \App\Support\Wita::format($round->closed_at) }}</span>
                @endif
            </div>

            <x-panel icon="users" title="Reviewer">
                @include('editorial.partials.round-reviewers')
                @if ($canManage && $item['isCurrent'])
                    @include('editorial.partials.reviewer-invite')
                @endif
            </x-panel>

            <x-panel icon="messages-square" title="Ruang diskusi">
                @if ($item['discussion']->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-muted">Belum ada percakapan di ronde ini. Review, rekomendasi, dan keputusan akan muncul di sini.</p>
                @else
                    <div class="space-y-2 p-4">
                        @foreach ($item['discussion'] as $entry)
                            @if ($entry['type'] === \App\Support\ReviewTimeline::ENTRY_REVIEW)
                                @include('editorial.partials.thread-review', ['review' => $entry['model']])
                            @elseif ($entry['type'] === \App\Support\ReviewTimeline::ENTRY_RECOMMENDATION)
                                @include('editorial.partials.thread-recommendation', ['sent' => $entry['model']])
                            @else
                                @include('editorial.partials.thread-decision', ['made' => $entry['model']])
                            @endif
                        @endforeach
                    </div>
                @endif
            </x-panel>

            @if ($item['revisions']->isNotEmpty())
                {{-- Sasaran gulir tombol "Lihat revisi & komentar". Di pembungkus: scroll-margin pada elemen overflow-hidden (x-panel) diabaikan browser --}}
                <div id="revisi-ronde-{{ $n }}" class="scroll-mt-below-file-bar">
                    <x-panel icon="file-pen" title="Revisi naskah" subtitle="Berkas dan balasan author atas keputusan ronde ini. Terpisah dari diskusi di atas.">
                        <div class="space-y-4 p-panel">
                            @foreach ($item['revisions'] as $sent)
                                @include('editorial.partials.round-revision')
                            @endforeach
                        </div>
                    </x-panel>
                </div>
            @endif
        </div>
    @empty
        <div class="space-y-stack">
            <x-panel icon="users" title="Reviewer" subtitle="Belum ada reviewer yang diundang.">
                @php $item = null; @endphp
                @include('editorial.partials.reviewer-invite')
            </x-panel>
        </div>
    @endforelse
</section>
