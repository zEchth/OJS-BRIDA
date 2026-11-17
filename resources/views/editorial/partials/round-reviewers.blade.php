{{-- editorial/partials/round-reviewers.blade.php -- Daftar reviewer satu ronde dan statusnya (tanpa isi review; isinya di ruang diskusi). Param: $item (satu elemen $rounds) --}}
@php
    $tones = ['invited' => 'gold', 'accepted' => 'info', 'completed' => 'ok', 'declined' => 'neutral', 'cancelled' => 'neutral'];
@endphp
@if ($item['reviews']->isEmpty())
    <p class="px-5 py-4 text-sm text-muted">Belum ada reviewer yang diundang di ronde ini.</p>
@else
    <ul class="divide-y divide-line">
        @foreach ($item['reviews'] as $review)
            <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-2 text-xs">
                <span class="flex min-w-0 items-center">
                    <span class="min-w-0">
                        <span class="block font-semibold text-ink">{{ $review->reviewer->name }}</span>
                        <span class="block text-[0.6875rem] text-muted">{{ $review->reviewer->email }}</span>
                        @if ($review->status === 'declined' && $review->decline_reason)
                            <span class="mt-1 block whitespace-pre-line text-xs text-ink/80">Alasan menolak: {{ $review->decline_reason }}</span>
                        @endif
                    </span>
                </span>
                <span class="flex flex-wrap items-center gap-3">
                    <span class="flex items-center gap-1 text-right text-xs text-muted">
                        @if ($review->status === 'invited' && $review->response_due_at) Jawab sebelum {{ \App\Support\Wita::date($review->response_due_at) }} @endif
                        @if ($review->status === 'accepted' && $review->deadline) Tenggat {{ \App\Support\Wita::date($review->deadline) }} @endif
                        @if ($review->status === 'completed' && $review->submitted_at) Masuk {{ \App\Support\Wita::format($review->submitted_at) }} @endif
                    </span>
                    <x-badge :tone="$tones[$review->status] ?? 'neutral'">{{ $review->statusLabel() }}</x-badge>
                    @if ($item['isCurrent'] && $review->status === 'accepted' && $review->deadline)
                        @include('editorial.partials.extend-deadline', ['target' => 'review', 'current' => $review->deadline, 'label' => 'review '.$review->reviewer->name, 'review' => $review])
                    @endif
                    @if ($canManage && $item['isCurrent'] && in_array($review->status, ['invited', 'accepted'], true))
                        <form method="POST" action="{{ route('journal.editorial.assigned.reviews.cancel', [$journal, $submission, $review]) }}"
                              data-confirm="Batalkan undangan reviewer ini?">
                            @csrf
                            <x-button type="submit" variant="outline" size="xs">Batalkan</x-button>
                        </form>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
@endif
