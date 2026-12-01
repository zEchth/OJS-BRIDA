<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;

/** Kartu ringkasan Admin Jurnal pada halaman Profil Jurnal tab Umum (menggantikan dasbor Admin Jurnal). */
class JournalAdminStats
{
    /**
     * @return list<array{label: string, value: int, tone?: string|null, href?: string}>
     */
    public static function for(Journal $journal): array
    {
        $submissions = fn () => DB::table('submissions')->where('journal_id', $journal->id);
        $pending     = DB::table('user_journal_roles')->where('journal_id', $journal->id)->where('status', 'pending')->count();
        $late        = $submissions()->whereIn('status', SubmissionStatus::active())->where('due_at', '<', now())->count();

        return [
            ['label' => 'Permintaan Peran', 'value' => $pending, 'tone' => $pending > 0 ? 'warn' : null, 'href' => route('journal.manage.members.index', [$journal, 'status' => 'pending'])],
            ['label' => 'Naskah Aktif', 'value' => $submissions()->whereIn('status', SubmissionStatus::active())->count()],
            ['label' => 'Terlambat', 'value' => $late, 'tone' => $late > 0 ? 'bad' : null],
            [
                'label' => 'Pengguna Aktif',
                'value' => DB::table('user_journal_roles')->where('journal_id', $journal->id)->where('status', 'active')->distinct()->count('user_id'),
                'href'  => route('journal.manage.members.index', [$journal, 'status' => 'active']),
            ],
        ];
    }
}
