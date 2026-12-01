{{-- reviewer/history.blade.php -- Riwayat reviewer: review yang sudah dikirim, ditolak, atau dibatalkan. --}}
@php $tones = ['completed' => 'ok', 'declined' => 'neutral', 'cancelled' => 'neutral']; @endphp
<x-layouts.app title="Riwayat" heading="Riwayat">
    <x-reviewer-tabs :journal="$journal" active="history" />

    <x-panel>
        @if ($reviews->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada riwayat" icon="clock">Review yang sudah dikirim, undangan yang ditolak, dan yang dibatalkan akan tampil di sini.</x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Status</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Rekomendasi</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tanggal</th>
                    </tr>
                </x-slot:head>

                @foreach ($reviews as $review)
                    @php $submission = $review->round->submission; @endphp
                    <tr>
                        <td class="whitespace-nowrap px-5 py-4"><x-submission-id :id="$submission->id" /></td>
                        <td class="max-w-sm px-5 py-4">
                            @if ($review->status === 'completed')
                                <a href="{{ route('journal.review.show', [$journal, $review]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a>
                            @else
                                <span class="line-clamp-2 font-medium text-ink" title="{{ $submission->display_title }}">{{ $submission->display_title }}</span>
                            @endif
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-badge :tone="$tones[$review->status] ?? 'neutral'">{{ $review->statusLabel() }}</x-badge><span class="text-xs text-muted">{{ $review->recommendationLabel() ?? '-' }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4"><x-badge :tone="$tones[$review->status] ?? 'neutral'">{{ $review->statusLabel() }}</x-badge></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $review->recommendationLabel() ?? '-' }}</td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4 tabular-nums text-ink-soft">{{ \App\Support\Wita::date($review->submitted_at ?? $review->responded_at ?? $review->updated_at, 'd M Y') }}</td>
                    </tr>
                @endforeach
            </x-table>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm text-muted">
                <span>Menampilkan {{ $reviews->firstItem() }}–{{ $reviews->lastItem() }} dari {{ $reviews->total() }}</span>
                {{ $reviews->links() }}
            </div>
        @endif
    </x-panel>
</x-layouts.app>
