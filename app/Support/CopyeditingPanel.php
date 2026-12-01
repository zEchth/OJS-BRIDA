<?php

namespace App\Support;

use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Services\CopyeditingAssigner;
use Illuminate\Support\Collection;

/**
 * Data bagian Copyediting di halaman detail naskah sisi editorial (EIC dan Section Editor). Bagian ini
 * menggantikan "Proses review" begitu naskah masuk copyediting; riwayat review tetap ada sebagai tab kedua.
 */
class CopyeditingPanel
{
    /**
     * Null bila pengguna tidak berhak atau naskah belum/tidak lagi di tahap copyediting dan production.
     *
     * @return array{copyediting: ?Copyediting, canAssign: bool, locked: bool, copyEditors: array<int, string>, history: Collection<int, SubmissionLog>, actions: array<string, string>}|null
     */
    public static function for(Submission $submission, User $user, CopyeditingAssigner $assigner): ?array
    {
        if (! $user->can('viewCopyediting', $submission)) {
            return null;
        }

        $submission->loadMissing(['copyediting.copyeditor:id,name,email', 'copyediting.assigner:id,name']);

        $locked    = $assigner->isLocked($submission);
        $canAssign = $user->can('assignCopyEditor', $submission) && ! $locked;

        return [
            'copyediting' => $submission->copyediting,
            'canAssign'   => $canAssign,
            'canClose'    => $user->can('closeCopyediting', $submission),
            'phase'       => $submission->copyediting?->phase(),
            'locked'      => $locked,
            'copyEditors' => $canAssign ? self::copyEditorOptions($submission, $assigner) : [],
            'files'       => $submission->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->orderBy('id')->get(),
            'history'     => $submission->logs()->where('action', 'like', 'copyedit\\_%')->with('user:id,name')->get(),
            'actions'     => SubmissionLog::EDITORIAL_LABELS,
        ];
    }

    /**
     * Pilihan Copy Editor: nama, email, dan jumlah tugasnya yang berjalan.
     *
     * @return array<int, string>
     */
    private static function copyEditorOptions(Submission $submission, CopyeditingAssigner $assigner): array
    {
        $candidates = $assigner->candidates($submission)->get(['users.id', 'users.name', 'users.email']);
        $load       = Workload::copyEditors($submission->journal, $candidates->pluck('id'));

        return $candidates->mapWithKeys(fn (User $candidate) => [$candidate->id => "{$candidate->name} ({$candidate->email}) · {$load[$candidate->id]}"])->all();
    }
}
