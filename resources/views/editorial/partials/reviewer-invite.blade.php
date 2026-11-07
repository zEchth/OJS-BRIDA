{{-- editorial/partials/reviewer-invite.blade.php -- Cari dan undang reviewer (Section Editor, hanya di ronde berjalan). Param: $reviews (semua), $item (ronde berjalan atau null) --}}
@php
    $currentReviews = $item ? $item['reviews'] : collect();
    $takenIds       = $currentReviews->whereIn('status', ['invited', 'accepted', 'completed'])->pluck('reviewer_id')->all();
    $reinvitable    = $currentReviews->whereIn('status', ['declined', 'cancelled'])->pluck('reviewer_id')->all();
@endphp
<div class="border-t border-line bg-cream/60 p-5">
    <h4 class="mb-3 flex items-center gap-2 text-sm font-bold text-ink"><x-icon name="plus" class="h-4 w-4" /> Undang reviewer</h4>
    <p class="mb-3 text-xs text-muted">Pilih dari akun berperan Reviewer di jurnal ini. @if (! $item) Undangan pertama memulai ronde review 1. @endif</p>
    <form method="GET" action="{{ route('journal.editorial.assigned.show', [$journal, $submission]) }}" class="flex flex-wrap items-end gap-3">
        <div class="flex-1 basis-64">
            <x-input name="cari_reviewer" label="Cari reviewer (nama atau email)" :value="$reviewerQuery" />
        </div>
        <x-button type="submit" variant="outline"><x-icon name="search" class="h-4 w-4" /> Cari</x-button>
    </form>

    @if ($reviewerQuery !== '')
        @if ($reviewerHits->isEmpty())
            <p class="mt-4 text-sm text-muted">Tidak ada reviewer yang cocok.</p>
        @else
            <ul class="mt-4 divide-y divide-line rounded-lg border border-line-strong bg-white">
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
