{{-- reviewer/active.blade.php -- Review Berjalan: undangan yang sudah diterima dan belum dikirim. --}}
<x-layouts.app title="Review Berjalan" heading="Review Berjalan">
    <x-reviewer-tabs :journal="$journal" active="active" />

    @if ($nearDue)
        <x-alert type="info" class="mb-6">Menampilkan review yang tenggatnya dalam 3 hari atau sudah lewat. <a href="{{ route('journal.review.active', $journal) }}" class="font-semibold underline">Tampilkan semua</a></x-alert>
    @endif

    <x-panel>
        @if ($reviews->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada review berjalan" icon="pen-line">Undangan yang Anda terima akan muncul di sini sampai review dikirim.</x-empty-state>
            </div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-5 py-3">ID</th>
                        <th scope="col" class="px-5 py-3">Judul</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Seksi</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Diterima</th>
                        <th scope="col" class="hidden md:table-cell px-5 py-3">Tenggat review</th>
                    </tr>
                </x-slot:head>

                @foreach ($reviews as $review)
                    @php $submission = $review->round->submission; @endphp
                    <tr>
                        <td class="relative whitespace-nowrap px-5 py-4">
                            <x-due-flag :at="$review->deadline" />
                            <x-submission-id :id="$submission->id" />
                        </td>
                        <td class="max-w-sm px-5 py-4"><a href="{{ route('journal.review.show', [$journal, $review]) }}" class="line-clamp-2 font-medium text-ink hover:underline" title="{{ $submission->display_title }}">{{ $submission->display_title }}</a><div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 md:hidden"><x-due-badge :at="$review->deadline" /><span class="text-xs text-muted">{{ $submission->section?->name }}</span></div></td>
                        <td class="hidden md:table-cell px-5 py-4 text-ink-soft">{{ $submission->section?->name }}</td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4 tabular-nums text-ink-soft">{{ \App\Support\Wita::date($review->responded_at, 'd M Y') }}</td>
                        <td class="hidden md:table-cell whitespace-nowrap px-5 py-4"><x-due-badge :at="$review->deadline" /></td>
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
