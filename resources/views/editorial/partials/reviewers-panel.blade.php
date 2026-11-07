{{-- editorial/partials/reviewers-panel.blade.php -- Reviewer naskah: daftar undangan dan form mengundang (Section Editor). --}}
@php
    $tones      = ['invited' => 'gold', 'accepted' => 'info', 'completed' => 'ok', 'declined' => 'neutral', 'cancelled' => 'neutral'];
    $currentRoundId = $currentRoundId ?? null;
    $currentReviews = $currentRoundId === null ? $reviews : $reviews->where('review_round_id', $currentRoundId);
    $takenIds       = $currentReviews->whereIn('status', ['invited', 'accepted', 'completed'])->pluck('reviewer_id')->all();
    $reinvitable    = $currentReviews->whereIn('status', ['declined', 'cancelled'])->pluck('reviewer_id')->all();
    $byRound        = $reviews->groupBy('review_round_id');
@endphp
<x-panel class="mb-6" title="Reviewer" :subtitle="$canManage ? 'Undang reviewer dari akun berperan Reviewer di jurnal ini. Undangan pertama memulai ronde review 1.' : 'Daftar reviewer dan review yang masuk (hanya baca).'">
    @if ($reviews->isEmpty())
        <p class="px-5 py-4 text-sm text-muted">Belum ada reviewer yang diundang.</p>
    @else
        @foreach ($byRound as $roundId => $roundReviews)
        @if ($byRound->count() > 1)
            <h3 class="border-b border-line bg-surface px-5 py-2 text-xs font-bold uppercase tracking-wide text-ink/70">Ronde {{ $roundReviews->first()->round->round_number }}{{ $roundId === $currentRoundId ? ' (berjalan)' : '' }}</h3>
        @endif
        <ul class="divide-y divide-line">
            @foreach ($roundReviews as $review)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                    <span class="min-w-0">
                        <span class="block font-semibold text-ink">{{ $review->reviewer->name }}</span>
                        <span class="block text-xs text-muted">{{ $review->reviewer->email }}</span>
                        @if ($review->status === 'declined' && $review->decline_reason)
                            <span class="mt-1 block whitespace-pre-line text-xs text-ink/80">Alasan menolak: {{ $review->decline_reason }}</span>
                        @endif
                        @if ($review->recommendation)
                            <span class="mt-1 block text-xs text-ink/80">Rekomendasi: <strong>{{ $review->recommendationLabel() }}</strong></span>
                            <details class="mt-1 text-xs text-ink/80">
                                <summary class="cursor-pointer font-semibold text-ink">Baca review</summary>
                                <p class="mt-2 font-semibold">Komentar untuk author</p>
                                <p class="whitespace-pre-line">{{ $review->comments_to_author }}</p>
                                <p class="mt-2 font-semibold">Komentar untuk editor (rahasia)</p>
                                <p class="whitespace-pre-line">{{ $review->comments_to_editor ?: '-' }}</p>
                                @if ($review->currentFiles()->isNotEmpty())
                                    <p class="mt-2 font-semibold">Lampiran</p>
                                    <ul class="list-disc pl-4">
                                        @foreach ($review->currentFiles() as $attachment)
                                            <li><a href="{{ route($reviewFileRoute, [$journal, $submission, $review, $attachment]) }}" class="underline decoration-gold underline-offset-2">{{ $attachment->file_name }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                            @if ($review->revisions->count() > 1)
                                @include('editorial.partials.review-versions', ['revisions' => $review->revisions])
                            @endif
                        @endif
                    </span>
                    <span class="flex items-center gap-3">
                        <span class="text-right text-xs text-muted">
                            @if ($review->status === 'invited' && $review->response_due_at) Jawab sebelum {{ $review->response_due_at->translatedFormat('j M Y') }} @endif
                            @if ($review->status === 'accepted' && $review->deadline) Tenggat {{ $review->deadline->translatedFormat('j M Y') }} @endif
                        </span>
                        <x-badge :tone="$tones[$review->status] ?? 'neutral'">{{ $review->statusLabel() }}</x-badge>
                        @if ($canManage && in_array($review->status, ['invited', 'accepted'], true) && ($currentRoundId === null || $review->review_round_id === $currentRoundId))
                            <form method="POST" action="{{ route('journal.editorial.assigned.reviews.cancel', [$journal, $submission, $review]) }}"
                                  data-confirm="Batalkan undangan reviewer ini?">
                                @csrf
                                <x-button type="submit" variant="outline" size="sm">Batalkan</x-button>
                            </form>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
        @endforeach
    @endif

    @if ($canManage)
        <div class="border-t border-line p-5">
            <form method="GET" action="{{ route('journal.editorial.assigned.show', [$journal, $submission]) }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 basis-64">
                    <x-input name="cari_reviewer" label="Cari reviewer (nama atau email)" :value="$reviewerQuery" />
                </div>
                <x-button type="submit" variant="outline">Cari</x-button>
            </form>

            @if ($reviewerQuery !== '')
                @if ($reviewerHits->isEmpty())
                    <p class="mt-4 text-sm text-muted">Tidak ada reviewer yang cocok.</p>
                @else
                    <ul class="mt-4 divide-y divide-line rounded-lg border border-line">
                        @foreach ($reviewerHits as $hit)
                            <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                                <span><span class="font-semibold text-ink">{{ $hit->name }}</span><span class="block text-xs text-muted">{{ $hit->email }}</span></span>
                                @if (in_array($hit->id, $takenIds, true))
                                    <x-badge tone="neutral">Sudah diundang</x-badge>
                                @else
                                    <form method="POST" action="{{ route('journal.editorial.assigned.reviewers.invite', [$journal, $submission]) }}">
                                        @csrf
                                        <input type="hidden" name="reviewer_id" value="{{ $hit->id }}">
                                        <x-button type="submit" variant="gold" size="sm">{{ in_array($hit->id, $reinvitable, true) ? 'Undang ulang' : 'Undang' }}</x-button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </div>
    @endif
</x-panel>
