<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Penutupan copyediting oleh Section Editor yang bertugas atau EIC: tugas selesai dan naskah masuk
 * production. Satu transaksi dengan baris naskah terkunci, sehingga penutupan dari dua tab hanya
 * membuat satu transisi.
 */
class CopyeditCloser
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @throws CopyeditingBlockedException
     */
    public function close(Submission $submission, User $actor): Copyediting
    {
        return DB::transaction(function () use ($submission, $actor): Copyediting {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardActor($locked, $actor);

            $copyediting = Copyediting::where('submission_id', $locked->id)->lockForUpdate()->first();

            if ($copyediting === null) {
                throw new CopyeditingBlockedException('Belum ada Copy Editor yang ditugaskan pada naskah ini.');
            }

            if ($copyediting->phase() === Copyediting::PHASE_COMPLETED) {
                throw new CopyeditingBlockedException('Copyediting naskah ini sudah ditutup.');
            }

            match ($copyediting->phase()) {
                Copyediting::PHASE_AWAITING_AUTHOR => throw new CopyeditingBlockedException('Author belum menjawab hasil sunting.'),
                Copyediting::PHASE_CORRECTING      => throw new CopyeditingBlockedException('Copy Editor belum mengirim perbaikan yang diminta author.'),
                Copyediting::PHASE_DRAFTING        => throw new CopyeditingBlockedException('Hasil sunting belum dikirim ke author.'),
                default                            => null,
            };

            $now = now();

            $copyediting->update(['status' => Copyediting::STATUS_COMPLETED, 'completed_at' => $now]);

            $locked->update([
                'status'           => SubmissionStatus::InProduction,
                'current_stage'    => DeadlineStage::Production->value,
                'stage_entered_at' => $now,
                'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::Production, $now),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $actor->id,
                'action'        => 'copyedit_completed',
                'from_status'   => SubmissionStatus::InCopyediting->value,
                'to_status'     => SubmissionStatus::InProduction->value,
                'meta'          => ['copyediting_id' => $copyediting->id, 'final_file_id' => $locked->latestCopyeditedFile()?->id],
            ]);

            $this->notifier->copyeditCompleted($locked, $copyediting->copyeditor);

            return $copyediting;
        });
    }

    /**
     * @throws CopyeditingBlockedException
     */
    private function guardActor(Submission $submission, User $actor): void
    {
        $fresh = $actor->fresh();

        $isEic           = $fresh?->hasRole(RoleSlug::Eic, $submission->journal) ?? false;
        $isSectionEditor = $submission->section_editor_id === $actor->id
            && ($fresh?->hasRole(RoleSlug::SectionEditor, $submission->journal) ?? false);

        if ((! $isEic && ! $isSectionEditor) || $submission->isWrittenBy($actor)) {
            throw new CopyeditingBlockedException('Anda tidak berwenang menutup copyediting naskah ini.');
        }

        if ($submission->status !== SubmissionStatus::InCopyediting) {
            throw new CopyeditingBlockedException('Naskah ini tidak sedang dalam tahap copyediting.');
        }
    }
}
