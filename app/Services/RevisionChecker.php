<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorRecommendation;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan revisi oleh Section Editor. Satu transaksi dengan baris naskah terkunci: klik ganda tidak
 * membuat pemeriksaan atau rekomendasi ganda. Cabang tanpa review ulang menutup revisi dan mengirim
 * rekomendasi baru ke EIC; cabang review ulang (ronde baru) dikerjakan di tiket berikutnya.
 */
class RevisionChecker
{
    public function __construct(
        private readonly SubmissionNotifier $notifier,
        private readonly ReviewInvitationManager $invitations,
    ) {}

    /**
     * @param  list<int>  $supplementaryIds  berkas pendukung revisi yang diteruskan ke reviewer (hanya saat review ulang)
     *
     * @throws RevisionBlockedException
     */
    public function check(
        Submission $submission,
        User $editor,
        bool $needsReReview,
        ?string $checkNotes,
        ?string $recommendation,
        ?string $commentsToEic,
        array $supplementaryIds = [],
    ): SubmissionRevision {
        return DB::transaction(function () use ($submission, $editor, $needsReReview, $checkNotes, $recommendation, $commentsToEic, $supplementaryIds): SubmissionRevision {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardEditor($locked, $editor);

            $revision = $locked->revisions()->where('status', SubmissionRevision::STATUS_SUBMITTED)->latest('revision_number')->lockForUpdate()->first();
            if ($revision === null) {
                throw new RevisionBlockedException('Tidak ada revisi yang menunggu pemeriksaan.');
            }

            if ($needsReReview) {
                return $this->startReReview($locked, $editor, $revision, $checkNotes, $supplementaryIds);
            }

            if (! in_array($recommendation, EditorRecommendation::RECOMMENDATIONS, true)) {
                throw new RevisionBlockedException('Pilih rekomendasi untuk EIC.', 'recommendation');
            }

            $now   = now();
            $round = $locked->reviewRounds()->reorder('round_number', 'desc')->lockForUpdate()->first()
                ?? ReviewRound::create([
                    'submission_id' => $locked->id,
                    'round_number'  => 1,
                    'status'        => ReviewRound::STATUS_CLOSED,
                    'started_at'    => $now,
                    'closed_at'     => $now,
                ]);

            $revision->update([
                'status'          => SubmissionRevision::STATUS_CHECKED,
                'needs_re_review' => false,
                'check_notes'     => filled($checkNotes) ? trim($checkNotes) : null,
                'checked_by'      => $editor->id,
                'checked_at'      => $now,
            ]);

            EditorRecommendation::create([
                'submission_id'     => $locked->id,
                'review_round_id'   => $round->id,
                'section_editor_id' => $editor->id,
                'recommendation'    => $recommendation,
                'comments_to_eic'   => filled($commentsToEic) ? trim($commentsToEic) : null,
            ]);

            $locked->update([
                'status'           => SubmissionStatus::AwaitingDecision,
                'current_stage'    => DeadlineStage::EicDecision->value,
                'stage_entered_at' => $now,
                'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::EicDecision, $now),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $editor->id,
                'action'        => 'revision_checked',
                'from_status'   => SubmissionStatus::RevisionSubmitted->value,
                'to_status'     => SubmissionStatus::AwaitingDecision->value,
                'meta'          => [
                    'submission_revision_id' => $revision->id,
                    'revision_number'        => $revision->revision_number,
                    'needs_re_review'        => false,
                    'recommendation'         => $recommendation,
                ],
            ]);

            $this->notifier->recommendationSent($locked, $editor);

            return $revision;
        });
    }

    /**
     * Review ulang: ronde baru, tahap respons reviewer, dan reviewer ronde sebelumnya yang review-nya selesai
     * diundang kembali secara otomatis (yang tidak lagi memenuhi syarat dilewati). SE bebas membatalkan
     * undangan itu dan mengundang reviewer lain.
     */
    private function startReReview(Submission $locked, User $editor, SubmissionRevision $revision, ?string $checkNotes, array $supplementaryIds): SubmissionRevision
    {
        $supplements = $locked->files()->where('revision_id', $revision->id)->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY);
        if (! SubmissionFile::forwardToReviewers($supplements, $supplementaryIds)) {
            throw new RevisionBlockedException('Berkas pendukung yang dipilih tidak dapat diteruskan ke reviewer.', 'forward_supplementary_ids');
        }

        $now      = now();
        $previous = $locked->reviewRounds()->reorder('round_number', 'desc')->lockForUpdate()->first();

        $carryIds = $previous === null
            ? collect()
            : $previous->reviews()->where('status', Review::STATUS_COMPLETED)->pluck('reviewer_id');

        $reviewers = $carryIds->isEmpty()
            ? collect()
            : $this->invitations->candidates($locked)->whereIn('users.id', $carryIds)->get();

        $round = ReviewRound::create([
            'submission_id' => $locked->id,
            'round_number'  => ($previous?->round_number ?? 0) + 1,
            'status'        => ReviewRound::STATUS_OPEN,
            'started_at'    => $now,
        ]);

        $revision->update([
            'status'          => SubmissionRevision::STATUS_CHECKED,
            'needs_re_review' => true,
            'check_notes'     => filled($checkNotes) ? trim($checkNotes) : null,
            'checked_by'      => $editor->id,
            'checked_at'      => $now,
        ]);

        $locked->update([
            'status'           => SubmissionStatus::InReview,
            'current_stage'    => DeadlineStage::ReviewerResponse->value,
            'stage_entered_at' => $now,
            'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::ReviewerResponse, $now),
        ]);

        $responseDueAt = StageDueDate::for($locked->journal_id, DeadlineStage::ReviewerResponse, $now);

        SubmissionLog::create([
            'submission_id' => $locked->id,
            'user_id'       => $editor->id,
            'action'        => 'revision_checked',
            'from_status'   => SubmissionStatus::RevisionSubmitted->value,
            'to_status'     => SubmissionStatus::InReview->value,
            'meta'          => [
                'submission_revision_id' => $revision->id,
                'revision_number'        => $revision->revision_number,
                'needs_re_review'        => true,
                'review_round_id'        => $round->id,
                'carried_over_reviewers' => $reviewers->count(),
            ] + array_filter(['forwarded_supplementary_ids' => $supplementaryIds]),
        ]);

        foreach ($reviewers as $reviewer) {
            Review::create([
                'review_round_id' => $round->id,
                'reviewer_id'     => $reviewer->id,
                'invited_by'      => $editor->id,
                'status'          => Review::STATUS_INVITED,
                'invited_at'      => $now,
                'response_due_at' => $responseDueAt,
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $editor->id,
                'action'        => 'reviewer_invited',
                'description'   => $reviewer->name,
                'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $round->id, 'reinvited' => false, 'carried_over' => true],
            ]);

            $this->notifier->reviewerInvited($locked, $reviewer);
        }

        return $revision;
    }

    /** Penjaga yang diulang di dalam transaksi: SE masih berhak dan revisi sudah dikirim author. */
    private function guardEditor(Submission $submission, User $editor): void
    {
        $fresh = $editor->fresh();

        if ($submission->section_editor_id !== $editor->id
            || ! $fresh?->hasRole(RoleSlug::SectionEditor, $submission->journal)
            || $submission->isWrittenBy($editor)) {
            throw new RevisionBlockedException('Anda bukan Section Editor yang bertugas pada naskah ini.');
        }

        if ($submission->status !== SubmissionStatus::RevisionSubmitted) {
            throw new RevisionBlockedException('Naskah ini tidak sedang menunggu pemeriksaan revisi.');
        }
    }
}
