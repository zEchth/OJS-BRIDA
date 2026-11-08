<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;

/** Kartu ringkasan Section Editor pada halaman Naskah (menggantikan dasbor Section Editor). */
class SectionEditorStats
{
    /**
     * Definisi tiap kartu sama dengan filter daftar Naskah yang ditautnya.
     *
     * @return list<array{label: string, value: int, tone?: string|null, href: string}>
     */
    public static function for(User $user, Journal $journal): array
    {
        $mine = fn () => Submission::query()->where('journal_id', $journal->id)->assignedToEditor($user);
        $list = fn (string $filter) => route('journal.editorial.assigned.index', [$journal, 'filter' => $filter]);
        $tone = fn (int $count, string $tone) => $count > 0 ? $tone : null;

        $needReviewer   = $mine()->needsReviewer()->count();
        $needEvaluation = $mine()->readyForEvaluation()->count();
        $revisionCheck  = $mine()->revisionAwaitingCheck()->count();
        $late           = $mine()->overdue()->count();

        return [
            ['label' => 'Naskah', 'value' => $mine()->active()->count(), 'href' => $list('aktif')],
            ['label' => 'Perlu Reviewer', 'value' => $needReviewer, 'tone' => $tone($needReviewer, 'warn'), 'href' => $list('perlu_reviewer')],
            ['label' => 'Perlu Evaluasi', 'value' => $needEvaluation, 'tone' => $tone($needEvaluation, 'warn'), 'href' => $list('siap_dievaluasi')],
            ['label' => 'Revisi Menunggu Diperiksa', 'value' => $revisionCheck, 'tone' => $tone($revisionCheck, 'warn'), 'href' => $list('revisi_diperiksa')],
            ['label' => 'Terlambat', 'value' => $late, 'tone' => $tone($late, 'bad'), 'href' => $list('terlambat')],
            ['label' => 'Copyediting', 'value' => $mine()->where('status', SubmissionStatus::InCopyediting->value)->count(), 'href' => route('journal.editorial.copyediting.index', $journal)],
            ['label' => 'Production', 'value' => $mine()->where('status', SubmissionStatus::InProduction->value)->count(), 'href' => $list('production')],
        ];
    }
}
