<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\User;

/** Jumlah naskah pada antrean Screening dan Menunggu Keputusan EIC, memakai himpunan yang sama dengan daftarnya. */
class EicQueueCounts
{
    /**
     * @return array{screening: int, decisions: int}
     */
    public static function for(Journal $journal, ?User $user = null): array
    {
        return [
            'screening' => $journal->submissions()->reorder()->where('status', SubmissionStatus::Submitted->value)->count(),
            'decisions' => $journal->submissions()->reorder()->awaitingDecision()->when($user, fn ($query) => $query->notWrittenBy($user))->count(),
        ];
    }
}
