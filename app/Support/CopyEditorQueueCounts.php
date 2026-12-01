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
            'tasks' => Copyediting::query()->openIn($journal)->where('copyeditor_id', $copyEditor->id)->count(),
        ];
    }
}
