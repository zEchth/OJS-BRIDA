{{-- editorial/partials/reviewer-invite.blade.php -- Cari dan undang reviewer (Section Editor, hanya di ronde berjalan). Daftar saran muncul saat kolom difokuskan dan diperbarui sambil mengetik (reviewerPicker, app.js); hasil Cari server tetap jadi cadangan. Param: $reviews (semua), $item (ronde berjalan atau null) --}}
@php
    $currentReviews = $item ? $item['reviews'] : collect();
    $takenIds       = $currentReviews->whereIn('status', ['invited', 'accepted', 'completed'])->pluck('reviewer_id')->all();
    $reinvitable    = $currentReviews->whereIn('status', ['declined', 'cancelled'])->pluck('reviewer_id')->all();
    $hitLoad        = \App\Support\Workload::reviewers($journal, $reviewerHits->pluck('id'));
@endphp
<div class="border-t border-line bg-cream/60 p-5">
    @if (! $item)
        <p class="mb-3 text-sm text-muted">Undangan pertama memulai ronde review 1.</p>
    @endif
    <div x-data="reviewerPicker({ url: @js(route('journal.editorial.assigned.reviewers.candidates', [$journal, $submission])), taken: @js(array_values($takenIds)), reinvite: @js(array_values($reinvitable)) })">
    <form method="GET" action="{{ route('journal.editorial.assigned.show', [$journal, $submission]) }}" class="flex flex-wrap items-end gap-3"
          @focusin="if ($event.target.name === 'cari_reviewer' && results === null) load($event.target.value)"
          @input="if ($event.target.name === 'cari_reviewer') queue($event.target.value)">
        <x-search-field size="compact" name="cari_reviewer" class="flex-1 basis-64 border-line-strong!" placeholder="Cari reviewer (nama atau email) di jurnal ini..." :value="$reviewerQuery" />
        <x-button type="submit" variant="gold" size="sm">Cari</x-button>
    </form>

    {{-- Saran langsung saat mengetik (menggantikan hasil Cari begitu dimuat) --}}
    <template x-if="results !== null">
        <div class="mt-4" aria-live="polite">
            <p x-show="failed" class="text-sm text-bad">Daftar reviewer gagal dimuat. Tekan Cari untuk mencoba lagi.</p>
            <p x-show="! failed && results.length === 0" class="text-sm text-muted">Tidak ada reviewer yang cocok.</p>
            <ul x-show="! failed && results.length > 0" class="divide-y divide-line rounded-lg border border-line-strong bg-white transition-opacity" :class="loading && 'opacity-60'">
                <template x-for="reviewer in results" :key="reviewer.id">
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                        <span class="min-w-0 flex-1 basis-52">
                            <span class="block truncate font-semibold text-ink" x-text="reviewer.name"></span><span class="block truncate text-xs text-muted" x-text="reviewer.email"></span>
                            <span x-show="reviewer.interests.length" class="mt-1.5 flex flex-wrap gap-1">
                                <span class="sr-only">Bidang keahlian:</span>
                                <template x-for="tag in reviewer.interests" :key="tag">
                                    <x-interest-tag x-text="tag" />
                                </template>
                            </span>
                            <span class="mt-1 block text-xs text-ink-soft" x-text="reviewer.workload"></span>
                            <span x-show="reviewer.coauthor" class="mt-0.5 block text-xs font-semibold text-warn">Tercantum sebagai co-author naskah ini</span>
                        </span>
                        <template x-if="stateOf(reviewer.id) === 'taken'">
                            <x-badge tone="neutral" class="ml-auto">Sudah diundang</x-badge>
                        </template>
                        <template x-if="stateOf(reviewer.id) !== 'taken'">
                            <form method="POST" action="{{ route('journal.editorial.assigned.reviewers.invite', [$journal, $submission]) }}" class="ml-auto shrink-0">
                                @csrf
                                <input type="hidden" name="reviewer_id" :value="reviewer.id">
                                <x-button type="submit" variant="gold" size="sm"><span x-text="stateOf(reviewer.id) === 'reinvite' ? 'Undang ulang' : 'Undang'"></span></x-button>
                            </form>
                        </template>
                    </li>
                </template>
            </ul>
        </div>
    </template>

    @if ($reviewerQuery !== '')
        <div x-show="results === null">
        @if ($reviewerHits->isEmpty())
            <p class="mt-4 text-sm text-muted">Tidak ada reviewer yang cocok.</p>
        @else
            <ul class="mt-4 divide-y divide-line rounded-lg border border-line-strong bg-white">
                @foreach ($reviewerHits as $hit)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                        <span class="min-w-0 flex-1 basis-52">
                            <span class="block font-semibold text-ink">{{ $hit->name }}</span><span class="block text-xs text-muted">{{ $hit->email }}</span>
                            @if ($hit->interestTags() !== [])
                                <span class="mt-1.5 flex flex-wrap gap-1">
                                    <span class="sr-only">Bidang keahlian:</span>
                                    @foreach ($hit->interestTags() as $tag)
                                        <x-interest-tag>{{ $tag }}</x-interest-tag>
                                    @endforeach
                                </span>
                            @endif
                            <span class="mt-1 block text-xs text-ink-soft">{{ $hitLoad[$hit->id] }}</span>
                            @if ($submission->listsAsCoauthor($hit))<span class="mt-0.5 block text-xs font-semibold text-warn">Tercantum sebagai co-author naskah ini</span>@endif
                        </span>
                        @if (in_array($hit->id, $takenIds, true))
                            <x-badge tone="neutral" class="ml-auto">Sudah diundang</x-badge>
                        @else
                            <form method="POST" action="{{ route('journal.editorial.assigned.reviewers.invite', [$journal, $submission]) }}" class="ml-auto shrink-0">
                                @csrf
                                <input type="hidden" name="reviewer_id" value="{{ $hit->id }}">
                                <x-button type="submit" variant="gold" size="sm">{{ in_array($hit->id, $reinvitable, true) ? 'Undang ulang' : 'Undang' }}</x-button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        </div>
    @endif
    </div>
</div>
