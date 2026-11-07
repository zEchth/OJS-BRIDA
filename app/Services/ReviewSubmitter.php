<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Review;
use App\Models\ReviewRevision;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pengiriman review oleh reviewer. Satu transaksi dengan naskah dan review terkunci, sehingga dua klik
 * tidak membuat versi ganda; pengiriman kedua mendapat ReviewBlockedException. Pengiriman pertama = versi 1.
 */
class ReviewSubmitter
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @param  array{recommendation: string, comments_to_author: string, comments_to_editor?: string|null}  $data
     *
     * @throws ReviewBlockedException
     */
    public function submit(Review $review, User $reviewer, array $data): void
    {
        DB::transaction(function () use ($review, $reviewer, $data): void {
            $submission = Submission::whereKey($review->round->submission_id)->lockForUpdate()->firstOrFail();
            $locked     = Review::whereKey($review->id)->lockForUpdate()->firstOrFail();

            if ($locked->reviewer_id !== $reviewer->id || ! $reviewer->fresh()?->hasRole(RoleSlug::Reviewer, $submission->journal)) {
                throw new ReviewBlockedException('Review ini bukan milik Anda.');
            }

            if ($locked->status === Review::STATUS_COMPLETED) {
                throw new ReviewBlockedException('Review ini sudah dikirim.');
            }

            if ($locked->status !== Review::STATUS_ACCEPTED) {
                throw new ReviewBlockedException('Review hanya dapat dikirim setelah undangan diterima.');
            }

            if ($submission->status !== SubmissionStatus::InReview || ! $locked->round->isOpen()) {
                throw new ReviewBlockedException('Naskah ini tidak sedang dalam review.');
            }

            $values = [
                'recommendation'     => $data['recommendation'],
                'comments_to_author' => trim($data['comments_to_author']),
                'comments_to_editor' => filled($data['comments_to_editor'] ?? null) ? trim($data['comments_to_editor']) : null,
            ];

            $locked->update($values + ['status' => Review::STATUS_COMPLETED, 'submitted_at' => now()]);

            ReviewRevision::create($values + ['review_id' => $locked->id, 'version_number' => 1, 'files' => []]);

            SubmissionLog::create([
                'submission_id' => $submission->id,
                'user_id'       => $reviewer->id,
                'action'        => 'review_submitted',
                'description'   => $reviewer->name,
                'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $locked->review_round_id, 'version' => 1],
            ]);

            $this->notifier->reviewSubmitted($submission, $reviewer);
        });
    }
}
