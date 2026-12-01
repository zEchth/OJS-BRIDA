<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Kartu ringkasan naskah milik seorang author (lintas jurnal), ditampilkan di halaman Naskah. */
class AuthorSubmissionStats
{
    /** Nilai filter status halaman Naskah untuk kartu "Perlu Revisi": semua status yang menunggu berkas dari author. */
    public const NEEDS_AUTHOR_FILTER = 'perlu_revisi';

    /** @var list<SubmissionStatus> */
    public const NEEDS_AUTHOR_STATUSES = [SubmissionStatus::RevisionRequired, SubmissionStatus::ReturnedForFix];

    /**
     * @return list<array{label: string, value: int, tone?: string|null, href?: string}>
     */
    public static function for(User $user): array
    {
        $mine = fn () => DB::table('submissions')->where('author_id', $user->id);

        $revisionCount = $mine()->whereIn('status', array_column(self::NEEDS_AUTHOR_STATUSES, 'value'))->count();

        return [
            ['label' => 'Total Naskah', 'value' => $mine()->count()],
            ['label' => 'Dalam Review', 'value' => $mine()->whereIn('status', ['in_review', 'awaiting_decision'])->count()],
            [
                'label' => 'Perlu Revisi',
                'value' => $revisionCount,
                'tone'  => $revisionCount > 0 ? 'warn' : null,
                'href'  => route('submissions.index', ['status' => self::NEEDS_AUTHOR_FILTER]),
            ],
            ['label' => 'Copyediting dan Produksi', 'value' => $mine()->whereIn('status', ['in_copyediting', 'in_production', 'scheduled'])->count()],
            [
                'label' => 'Terbit',
                'value' => $mine()->where('status', SubmissionStatus::Published->value)->count(),
                'href'  => route('submissions.index', ['status' => SubmissionStatus::Published->value]),
            ],
        ];
    }
}
