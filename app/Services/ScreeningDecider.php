<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\Submission;
use App\Models\SubmissionFile;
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
     * @param  list<int>  $supplementaryIds  berkas pendukung naskah awal yang diteruskan ke reviewer
     * @return bool false bila naskah sudah diputuskan (sudah bukan `submitted`)
     *
     * @throws ScreeningBlockedException bila EIC tidak berhak, Section Editor atau berkas pilihan tidak valid
     */
    public function sendToReview(Submission $submission, User $eic, int $sectionEditorId, ?string $internalNotes, array $supplementaryIds = []): bool
    {
        return DB::transaction(function () use ($submission, $eic, $sectionEditorId, $internalNotes, $supplementaryIds): bool {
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

            $supplements = $locked->files()->where('file_stage', SubmissionFile::STAGE_SUBMISSION)->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY);
            if (! SubmissionFile::forwardToReviewers($supplements, $supplementaryIds)) {
                throw new ScreeningBlockedException('Berkas pendukung yang dipilih tidak dapat diteruskan ke reviewer.', 'forward_supplementary_ids');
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
                'meta'          => array_filter(['section_editor_id' => $editor->id, 'forwarded_supplementary_ids' => $supplementaryIds]),
            ]);

            $this->notifier->sentToReview($locked, $editor);

            return true;
        });
    }

    /**
     * Mengembalikan naskah agar author memperbaiki berkas (mis. identitas penulis masih tercantum) lalu mengirim
     * ulang. Selama menunggu author tidak ada tahap maupun tenggat. Catatan untuk author wajib.
     *
     * @return bool false bila naskah sudah diputuskan (sudah bukan `submitted`)
     *
     * @throws ScreeningBlockedException bila EIC tidak berhak
     */
    public function returnForFix(Submission $submission, User $eic, string $commentsToAuthor, ?string $internalNotes): bool
    {
        return DB::transaction(function () use ($submission, $eic, $commentsToAuthor, $internalNotes): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SubmissionStatus::Submitted) {
                return false;
            }

            $this->guardEic($locked, $eic);

            $locked->update([
                'status'        => SubmissionStatus::ReturnedForFix,
                'current_stage' => null,
                'due_at'        => null,
            ]);

            EditorialDecision::create([
                'submission_id'      => $locked->id,
                'editor_id'          => $eic->id,
                'decision_stage'     => EditorialDecision::STAGE_SCREENING,
                'decision'           => EditorialDecision::RETURN_FOR_FIX,
                'comments_to_author' => trim($commentsToAuthor),
                'internal_notes'     => filled($internalNotes) ? trim($internalNotes) : null,
                'decided_at'         => now(),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $eic->id,
                'action'        => 'returned_for_fix',
                'from_status'   => SubmissionStatus::Submitted->value,
                'to_status'     => SubmissionStatus::ReturnedForFix->value,
            ]);

            $this->notifier->returnedForFix($locked);

            return true;
        });
    }

    /**
     * Menolak naskah pada tahap screening (final). Alasan untuk author wajib; catatan internal tidak
     * pernah terlihat author.
     *
     * @param  SubmissionStatus  $expected  status yang dilihat EIC saat memutuskan: `submitted`, atau
     *                                      `returned_for_fix` untuk menutup naskah yang tidak kunjung diperbaiki
     * @return bool false bila status naskah sudah berubah sejak dilihat EIC
     *
     * @throws ScreeningBlockedException bila EIC tidak berhak
     */
    public function deskReject(Submission $submission, User $eic, string $commentsToAuthor, ?string $internalNotes, SubmissionStatus $expected = SubmissionStatus::Submitted): bool
    {
        return DB::transaction(function () use ($submission, $eic, $commentsToAuthor, $internalNotes, $expected): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== $expected || ! $expected->canTransitionTo(SubmissionStatus::DeskRejected)) {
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
                'from_status'   => $expected->value,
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
