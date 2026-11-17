<?php

namespace App\Support;

use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Kartu ringkasan Copy Editor di atas tab Copyediting (menggantikan dasbor Copy Editor). Definisi tiap kartu sama dengan
 * filter halaman Penugasan yang ditautnya; "Selesai" tidak dijadikan kartu karena sudah menjadi tab.
 */
class CopyEditorStats
{
    /**
     * @return list<array{label: string, value: int, tone?: string|null, href: string}>
     */
    public static function for(User $copyEditor, Journal $journal): array
    {
        $jobs = fn () => DB::table('copyediting as c')
            ->join('submissions as s', 's.id', '=', 'c.submission_id')
            ->where('c.copyeditor_id', $copyEditor->id)
            ->where('s.journal_id', $journal->id)
            ->whereIn('s.status', array_map(fn ($status) => $status->value, Copyediting::taskVisibleStatuses()));

        $late = $jobs()->where('c.status', '!=', 'completed')->where('c.due_date', '<', now())->count();
        $list = fn (string $filter) => route('journal.copyediting.index', [$journal, 'filter' => $filter]);

        return [
            ['label' => 'Ditugaskan', 'value' => $jobs()->where('c.status', 'assigned')->count(), 'href' => $list('assigned')],
            ['label' => 'Dikerjakan', 'value' => $jobs()->where('c.status', 'in_progress')->count(), 'href' => $list('in_progress')],
            ['label' => 'Terlambat', 'value' => $late, 'tone' => $late > 0 ? 'bad' : null, 'href' => $list('terlambat')],
        ];
    }
}
