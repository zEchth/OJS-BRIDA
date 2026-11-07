<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan EIC pada tahap Screening. Satu transaksi dengan baris naskah terkunci: dua EIC (atau dua
 * klik) serentak tidak bisa membuat keputusan atau log ganda; yang kedua mendapat `false`.
 */
class ScreeningDecider
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Meloloskan naskah, menugaskan Section Editor, dan memulai tahap penugasan editor dalam satu aksi.
     *
     * @return bool false bila naskah sudah diputuskan (sudah bukan `submitted`)
     *
     * @throws ScreeningBlockedException bila EIC tidak berhak atau Section Editor tidak valid
     */
    public function sendToReview(Submission $submission, User $eic, int $sectionEditorId, ?string $internalNotes): bool
    {
        return DB::transaction(function () use ($submission, $eic, $sectionEditorId, $internalNotes): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SubmissionStatus::Submitted) {
                return false;
            }

            $this->guardEic($locked, $eic);

            $editor = $locked->section->assignableEditors()->whereKey($sectionEditorId)->first();
            if ($editor === null) {
                throw new ScreeningBlockedException(
                    $locked->section->assignableEditors()->doesntExist()
                        ? 'Seksi ini belum punya Section Editor aktif. Minta Admin Jurnal menambahkannya.'
                        : 'Section Editor yang dipilih tidak dapat ditugaskan pada seksi ini.',
                    'section_editor_id'
                );
            }

            $now = now();

            $locked->update([
                'status'                     => SubmissionStatus::InReview,
                'current_stage'              => DeadlineStage::EditorAssignment->value,
                'stage_entered_at'           => $now,
                'due_at'                     => StageDueDate::for($locked->journal_id, DeadlineStage::EditorAssignment, $now),
                'section_editor_id'          => $editor->id,
                'section_editor_assigned_at' => $now,
            ]);

            EditorialDecision::create([
                'submission_id'  => $locked->id,
                'editor_id'      => $eic->id,
                'decision_stage' => EditorialDecision::STAGE_SCREENING,
                'decision'       => EditorialDecision::SEND_TO_REVIEW,
                'internal_notes' => filled($internalNotes) ? trim($internalNotes) : null,
                'decided_at'     => $now,
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $eic->id,
                'action'        => 'sent_to_review',
                'from_status'   => SubmissionStatus::Submitted->value,
                'to_status'     => SubmissionStatus::InReview->value,
                'meta'          => ['section_editor_id' => $editor->id],
            ]);

            $this->notifier->sentToReview($locked, $editor);

            return true;
        });
    }

    /**
     * Menolak naskah pada tahap screening (final). Alasan untuk author wajib; catatan internal tidak
     * pernah terlihat author.
     *
     * @return bool false bila naskah sudah diputuskan (sudah bukan `submitted`)
     *
     * @throws ScreeningBlockedException bila EIC tidak berhak
     */
    public function deskReject(Submission $submission, User $eic, string $commentsToAuthor, ?string $internalNotes): bool
    {
        return DB::transaction(function () use ($submission, $eic, $commentsToAuthor, $internalNotes): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SubmissionStatus::Submitted) {
                return false;
            }

            $this->guardEic($locked, $eic);

            $now = now();

            $locked->update([
                'status'        => SubmissionStatus::DeskRejected,
                'current_stage' => null,
                'due_at'        => null,
            ]);

            EditorialDecision::create([
                'submission_id'      => $locked->id,
                'editor_id'          => $eic->id,
                'decision_stage'     => EditorialDecision::STAGE_SCREENING,
                'decision'           => EditorialDecision::DESK_REJECT,
                'comments_to_author' => trim($commentsToAuthor),
                'internal_notes'     => filled($internalNotes) ? trim($internalNotes) : null,
                'decided_at'         => $now,
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $eic->id,
                'action'        => 'desk_rejected',
                'from_status'   => SubmissionStatus::Submitted->value,
                'to_status'     => SubmissionStatus::DeskRejected->value,
            ]);

            $this->notifier->deskRejected($locked);

            return true;
        });
    }

    /**
     * Penjaga yang diulang di dalam transaksi: peran EIC masih aktif di jurnal naskah dan EIC bukan
     * penulis naskah (konflik kepentingan).
     */
    private function guardEic(Submission $submission, User $eic): void
    {
        if (! $eic->fresh()?->hasRole(RoleSlug::Eic, $submission->journal)) {
            throw new ScreeningBlockedException('Anda bukan EIC aktif di jurnal ini.');
        }

        if ($submission->isWrittenBy($eic)) {
            throw new ScreeningBlockedException('Anda adalah penulis naskah ini sehingga tidak dapat memutuskannya. EIC lain harus memprosesnya.');
        }
    }
}
