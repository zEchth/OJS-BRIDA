<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Review;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Jawaban reviewer atas undangan. Satu transaksi dengan review dan naskah terkunci, sehingga dua klik
 * atau dua tab tidak bisa menjawab dua kali; jawaban kedua mendapat ReviewBlockedException.
 */
class ReviewResponder
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Menerima undangan: mengisi `responded_at` dan `deadline` (durasi tahap review). Penerimaan pertama
     * memindahkan tahap naskah dari respons reviewer ke review.
     *
     * @throws ReviewBlockedException
     */
    public function accept(Review $review, User $reviewer): void
    {
        DB::transaction(function () use ($review, $reviewer): void {
            [$submission, $locked] = $this->lockPending($review, $reviewer);

            $now = now();

            $locked->update([
                'status'       => Review::STATUS_ACCEPTED,
                'responded_at' => $now,
                'deadline'     => StageDueDate::for($submission->journal_id, DeadlineStage::Review, $now),
            ]);

            if ($submission->current_stage === DeadlineStage::ReviewerResponse->value) {
                $submission->update([
                    'current_stage'    => DeadlineStage::Review->value,
                    'stage_entered_at' => $now,
                    'due_at'           => StageDueDate::for($submission->journal_id, DeadlineStage::Review, $now),
                ]);
            }

            $this->log($submission, $reviewer, 'reviewer_accepted', $locked);
            $this->notifier->reviewAccepted($submission, $reviewer);
        });
    }

    /**
     * Menolak undangan dengan alasan; Section Editor akan mencari penggantinya.
     *
     * @throws ReviewBlockedException
     */
    public function decline(Review $review, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($review, $reviewer, $reason): void {
            [$submission, $locked] = $this->lockPending($review, $reviewer);

            $locked->update([
                'status'         => Review::STATUS_DECLINED,
                'responded_at'   => now(),
                'decline_reason' => trim($reason),
            ]);

            $this->log($submission, $reviewer, 'reviewer_declined', $locked);
            $this->notifier->reviewDeclined($submission, $reviewer);
        });
    }

    /**
     * Mengunci naskah dan review, lalu memastikan undangan ini milik reviewer, masih menunggu jawaban,
     * dan naskahnya masih dalam review di ronde yang terbuka.
     *
     * @return array{0: Submission, 1: Review}
     *
     * @throws ReviewBlockedException
     */
    private function lockPending(Review $review, User $reviewer): array
    {
        $submissionId = $review->round->submission_id;
        $submission   = Submission::whereKey($submissionId)->lockForUpdate()->firstOrFail();
        $locked       = Review::whereKey($review->id)->lockForUpdate()->firstOrFail();

        if ($locked->reviewer_id !== $reviewer->id || ! $reviewer->fresh()?->hasRole(RoleSlug::Reviewer, $submission->journal)) {
            throw new ReviewBlockedException('Undangan ini bukan milik Anda.');
        }

        // Section Editor naskah tidak boleh sekaligus menjadi reviewernya (temuan audit F03)
        if ($submission->section_editor_id === $reviewer->id) {
            throw new ReviewBlockedException('Anda Section Editor naskah ini, sehingga tidak dapat sekaligus menjadi reviewernya.');
        }

        if ($locked->status !== Review::STATUS_INVITED) {
            throw new ReviewBlockedException('Undangan ini sudah dijawab atau dibatalkan.');
        }

        if ($submission->status !== SubmissionStatus::InReview || ! $locked->round->isOpen()) {
            throw new ReviewBlockedException('Naskah ini tidak sedang dalam review.');
        }

        return [$submission, $locked];
    }

    private function log(Submission $submission, User $reviewer, string $action, Review $review): void
    {
        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $reviewer->id,
            'action'        => $action,
            'description'   => $reviewer->name,
            'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $review->review_round_id],
        ]);
    }
}
