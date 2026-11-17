<?php

namespace App\Support;

use App\Models\Journal;
use App\Models\Review;
use App\Models\User;

/** Jumlah undangan menunggu dan review berjalan Reviewer, memakai himpunan yang sama dengan halaman Undangan dan Review Berjalan. */
class ReviewerQueueCounts
{
    /**
     * @return array{invitations: int, active: int}
     */
    public static function for(User $reviewer, Journal $journal): array
    {
        $live = fn (string $status) => Review::query()->liveFor($reviewer, $journal, $status)->count();

        return [
            'invitations' => $live(Review::STATUS_INVITED),
            'active'      => $live(Review::STATUS_ACCEPTED),
        ];
    }
}
