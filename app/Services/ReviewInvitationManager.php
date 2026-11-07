<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Undangan reviewer oleh Section Editor. Satu transaksi dengan baris naskah terkunci, sehingga
 * dua klik atau dua permintaan serentak tidak membuat ronde atau undangan ganda.
 */
class ReviewInvitationManager
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Akun yang boleh diundang untuk naskah ini: aktif, peran Reviewer aktif di jurnal naskah, bukan
     * penulis (pengirim atau co-author berakun), dan bukan Section Editor naskah itu sendiri.
     *
     * @return Builder<User>
     */
    public function candidates(Submission $submission): Builder
    {
        return User::query()
            ->where('users.is_active', true)
            ->whereKeyNot($submission->section_editor_id)
            ->whereKeyNot($submission->author_id)
            ->whereDoesntHave('contributions', fn ($query) => $query->where('submission_id', $submission->id))
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $submission->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', RoleSlug::Reviewer->value)))
            ->orderBy('users.name');
    }

    /**
     * Mengundang reviewer. Undangan pertama membuat ronde 1 dan memindahkan tahap ke respons reviewer.
     * Reviewer yang sebelumnya menolak atau dibatalkan di ronde yang sama diaktifkan kembali.
     *
     * @throws ReviewBlockedException
     */
    public function invite(Submission $submission, User $editor, int $reviewerId): Review
    {
        return DB::transaction(function () use ($submission, $editor, $reviewerId): Review {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardEditor($locked, $editor);

            $reviewer = $this->candidates($locked)->whereKey($reviewerId)->first();
            if ($reviewer === null) {
                throw new ReviewBlockedException('Reviewer yang dipilih tidak dapat diundang untuk naskah ini.', 'reviewer_id');
            }

            $now   = now();
            $round = $locked->reviewRounds()->reorder('round_number', 'desc')->first();

            if ($round !== null && ! $round->isOpen()) {
                throw new ReviewBlockedException('Ronde review naskah ini sudah ditutup.');
            }

            if ($round === null) {
                $round = ReviewRound::create(['submission_id' => $locked->id, 'round_number' => 1, 'started_at' => $now]);
            }

            if ($locked->current_stage === DeadlineStage::EditorAssignment->value) {
                $locked->update([
                    'current_stage'    => DeadlineStage::ReviewerResponse->value,
                    'stage_entered_at' => $now,
                    'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::ReviewerResponse, $now),
                ]);
            }

            $responseDueAt = StageDueDate::for($locked->journal_id, DeadlineStage::ReviewerResponse, $now);
            $review        = $round->reviews()->where('reviewer_id', $reviewer->id)->lockForUpdate()->first();
            $reinvited     = false;

            if ($review === null) {
                $review = Review::create([
                    'review_round_id' => $round->id,
                    'reviewer_id'     => $reviewer->id,
                    'invited_by'      => $editor->id,
                    'status'          => Review::STATUS_INVITED,
                    'invited_at'      => $now,
                    'response_due_at' => $responseDueAt,
                ]);
            } elseif (in_array($review->status, [Review::STATUS_DECLINED, Review::STATUS_CANCELLED], true)) {
                $review->update([
                    'invited_by'      => $editor->id,
                    'status'          => Review::STATUS_INVITED,
                    'invited_at'      => $now,
                    'response_due_at' => $responseDueAt,
                    'responded_at'    => null,
                    'decline_reason'  => null,
                    'deadline'        => null,
                ]);
                $reinvited = true;
            } else {
                throw new ReviewBlockedException('Reviewer ini sudah punya undangan aktif pada naskah ini.', 'reviewer_id');
            }

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $editor->id,
                'action'        => 'reviewer_invited',
                'description'   => $reviewer->name,
                'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $round->id, 'reinvited' => $reinvited],
            ]);

            $this->notifier->reviewerInvited($locked, $reviewer);

            return $review;
        });
    }

    /**
     * Membatalkan undangan atau review yang berjalan (belum dikirim).
     *
     * @throws ReviewBlockedException
     */
    public function cancel(Submission $submission, Review $review, User $editor): void
    {
        DB::transaction(function () use ($submission, $review, $editor): void {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardEditor($locked, $editor);

            $current = Review::whereKey($review->id)->lockForUpdate()->firstOrFail();

            if (! in_array($current->status, [Review::STATUS_INVITED, Review::STATUS_ACCEPTED], true)) {
                throw new ReviewBlockedException('Undangan ini sudah tidak berjalan sehingga tidak dapat dibatalkan.');
            }

            $current->update(['status' => Review::STATUS_CANCELLED]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $editor->id,
                'action'        => 'reviewer_cancelled',
                'description'   => $current->reviewer->name,
                'meta'          => ['reviewer_id' => $current->reviewer_id, 'review_round_id' => $current->review_round_id],
            ]);
        });
    }

    /** Penjaga yang diulang di dalam transaksi: SE masih berhak dan naskah masih dalam review. */
    private function guardEditor(Submission $submission, User $editor): void
    {
        $fresh = $editor->fresh();

        if ($submission->section_editor_id !== $editor->id
            || ! $fresh?->hasRole(RoleSlug::SectionEditor, $submission->journal)
            || $submission->isWrittenBy($editor)) {
            throw new ReviewBlockedException('Anda bukan Section Editor yang bertugas pada naskah ini.');
        }

        if ($submission->status !== SubmissionStatus::InReview) {
            throw new ReviewBlockedException('Naskah ini tidak sedang dalam review.');
        }
    }
}
