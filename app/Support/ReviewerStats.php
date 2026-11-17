<?php

namespace App\Support;

use App\Models\Journal;
use App\Models\Review;
use App\Models\User;

/**
 * Kartu ringkasan Reviewer di atas tab Review (menggantikan dasbor Reviewer). Jumlah Undangan dan Review Berjalan
 * ada pada tab (ReviewerQueueCounts); kartu hanya memuat yang bukan pengulang tab. Reviewer tidak melihat data author (double-blind).
 */
class ReviewerStats
{
    /**
     * @return list<array{label: string, value: int, tone?: string|null, href: string}>
     */
    public static function for(User $reviewer, Journal $journal): array
    {
        $completed = Review::query()
            ->where('reviewer_id', $reviewer->id)
            ->where('status', Review::STATUS_COMPLETED)
            ->whereHas('round.submission', fn ($submission) => $submission->where('journal_id', $journal->id))
            ->count();

        $nearDue = Review::query()
            ->liveFor($reviewer, $journal, Review::STATUS_ACCEPTED)
            ->where('reviews.deadline', '<=', now()->addDays(3))
            ->count();

        return [
            ['label' => 'Mendekati Tenggat', 'value' => $nearDue, 'tone' => $nearDue > 0 ? 'warn' : null, 'href' => route('journal.review.active', [$journal, 'mendekati' => 1])],
            ['label' => 'Selesai', 'value' => $completed, 'href' => route('journal.review.history', $journal)],
        ];
    }
}
