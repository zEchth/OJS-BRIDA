<?php

namespace App\Support;

use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\User;

/** Jumlah tugas Copy Editor yang belum selesai, memakai himpunan yang sama dengan daftar Penugasan (tanpa filter). */
class CopyEditorQueueCounts
{
    /**
     * @return array{tasks: int}
     */
    public static function for(User $copyEditor, Journal $journal): array
    {
        return [
            'tasks' => Copyediting::query()
                ->where('copyeditor_id', $copyEditor->id)
                ->where('status', '!=', Copyediting::STATUS_COMPLETED)
                ->whereHas('submission', fn ($query) => $query->where('journal_id', $journal->id)
                    ->whereIn('status', array_map(fn ($status) => $status->value, Copyediting::taskVisibleStatuses())))
                ->count(),
        ];
    }
}
