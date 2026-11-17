<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\User;

/** Jumlah naskah Section Editor pada tahap Copyediting dan Production, memakai himpunan yang sama dengan daftarnya. */
class SectionEditorQueueCounts
{
    /**
     * @return array{copyediting: int, production: int}
     */
    public static function for(User $editor, Journal $journal): array
    {
        $assigned = fn (SubmissionStatus $status) => $journal->submissions()
            ->reorder()
            ->assignedToEditor($editor)
            ->where('status', $status->value)
            ->count();

        return [
            'copyediting' => $assigned(SubmissionStatus::InCopyediting),
            'production'  => $assigned(SubmissionStatus::InProduction),
        ];
    }
}
