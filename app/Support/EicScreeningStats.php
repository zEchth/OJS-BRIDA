<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Kartu ringkasan EIC pada halaman Screening (menggantikan dasbor EIC). */
class EicScreeningStats
{
    /**
     * @return list<array{label: string, value: int, tone?: string|null, href: string}>
     */
    public static function for(User $user, Journal $journal): array
    {
        $submissions = fn () => DB::table('submissions')->where('journal_id', $journal->id);
        $status      = fn (SubmissionStatus $status) => $submissions()->where('status', $status->value)->count();

        // Semua tahap berbatas waktu; himpunan yang sama dengan daftar Semua Naskah dengan filter terlambat
        $late = $journal->submissions()->reorder()->overdue()->count();

        return [
            ['label' => 'Terlambat', 'value' => $late, 'tone' => $late > 0 ? 'bad' : null, 'href' => route('journal.editorial.submissions.index', [$journal, 'terlambat' => 1])],
            ['label' => 'Dalam Review', 'value' => $status(SubmissionStatus::InReview), 'href' => route('journal.editorial.submissions.index', [$journal, 'status' => SubmissionStatus::InReview->value])],
            ['label' => 'Copyediting', 'value' => Submission::query()->where('journal_id', $journal->id)->inCopyeditingFor($user)->count(), 'href' => route('journal.editorial.copyediting.index', $journal)],
            ['label' => 'Production', 'value' => $status(SubmissionStatus::InProduction), 'href' => route('journal.editorial.submissions.index', [$journal, 'status' => SubmissionStatus::InProduction->value])],
            ['label' => 'Edisi Terjadwal', 'value' => DB::table('issues')->where('journal_id', $journal->id)->where('status', 'scheduled')->count(), 'href' => route('journal.editorial.issues.index', [$journal, 'status' => 'scheduled'])],
        ];
    }
}
