<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\IssueArticle;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Penghentian naskah yang sudah diterima tetapi belum terbit (copyediting, production, terjadwal) oleh EIC
 * atau Admin Jurnal. Naskah menjadi `withdrawn`, tugas copyediting yang belum selesai dibatalkan, artikel
 * dikeluarkan dari edisi, dan alasan wajib dicatat di log serta dikirim ke author. Satu transaksi dengan baris
 * naskah terkunci, sehingga dua permintaan serentak hanya menghentikan sekali. Artikel terbit tidak bisa
 * dihentikan di sini (retraksi di luar lingkup).
 */
class SubmissionTerminator
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @throws SubmissionTerminationBlockedException
     */
    public function terminate(Submission $submission, User $actor, string $reason): Submission
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new SubmissionTerminationBlockedException('Alasan penghentian wajib diisi.', 'reason');
        }

        return DB::transaction(function () use ($submission, $actor, $reason): Submission {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardActor($locked, $actor);

            $from = $locked->status;

            if ($from === SubmissionStatus::Published) {
                throw new SubmissionTerminationBlockedException('Artikel yang sudah terbit tidak dapat dihentikan.');
            }

            if (! $from->canBeTerminated()) {
                throw new SubmissionTerminationBlockedException('Hanya naskah yang sudah diterima dan belum terbit yang dapat dihentikan.');
            }

            $copyediting = Copyediting::where('submission_id', $locked->id)->lockForUpdate()->first();
            if ($copyediting !== null && $copyediting->status !== Copyediting::STATUS_COMPLETED) {
                $copyediting->update(['status' => Copyediting::STATUS_CANCELLED]);
            }

            $issueId = null;
            $article = IssueArticle::where('submission_id', $locked->id)->lockForUpdate()->first();
            if ($article !== null) {
                $issueId = $article->issue_id;
                $article->delete();
                $this->renumber($issueId);
            }

            $locked->update([
                'status'        => SubmissionStatus::Withdrawn,
                'current_stage' => null,
                'due_at'        => null,
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $actor->id,
                'action'        => 'terminated',
                'from_status'   => $from->value,
                'to_status'     => SubmissionStatus::Withdrawn->value,
                'description'   => $reason,
                'meta'          => ['issue_id' => $issueId, 'copyediting_id' => $copyediting?->id],
            ]);

            $this->notifier->submissionTerminated($locked, $actor, $reason, $copyediting);

            return $locked;
        });
    }

    /**
     * @throws SubmissionTerminationBlockedException
     */
    private function guardActor(Submission $submission, User $actor): void
    {
        $fresh = $actor->fresh();

        $allowed = $fresh !== null
            && ($fresh->hasRole(RoleSlug::Eic, $submission->journal) || $fresh->hasRole(RoleSlug::JournalAdmin, $submission->journal))
            && ! $submission->isWrittenBy($actor);

        if (! $allowed) {
            throw new SubmissionTerminationBlockedException('Anda tidak berwenang menghentikan naskah ini.');
        }
    }

    private function renumber(int $issueId): void
    {
        IssueArticle::where('issue_id', $issueId)->orderBy('sequence')->orderBy('id')->get()
            ->values()
            ->each(function (IssueArticle $item, int $index): void {
                if ($item->sequence !== $index + 1) {
                    $item->update(['sequence' => $index + 1]);
                }
            });
    }
}
