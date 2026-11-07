<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorRecommendation;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Rekomendasi Section Editor ke EIC. Satu transaksi dengan baris naskah terkunci: klik ganda atau dua
 * tab tidak membuat rekomendasi ganda. Rekomendasi bersifat final dan menutup ronde review.
 */
class RecommendationSender
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @throws ReviewBlockedException
     */
    public function send(Submission $submission, User $editor, string $recommendation, ?string $commentsToEic, bool $confirmActiveInvitations): EditorRecommendation
    {
        return DB::transaction(function () use ($submission, $editor, $recommendation, $commentsToEic, $confirmActiveInvitations): EditorRecommendation {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            $this->guardEditor($locked, $editor);

            $round = $locked->reviewRounds()->reorder('round_number', 'desc')->lockForUpdate()->first();
            if ($round === null || ! $round->isOpen()) {
                throw new ReviewBlockedException('Tidak ada ronde review yang terbuka untuk naskah ini.');
            }

            $reviews = $round->reviews()->lockForUpdate()->get();

            if ($reviews->where('status', Review::STATUS_COMPLETED)->isEmpty()) {
                throw new ReviewBlockedException('Rekomendasi baru bisa dikirim setelah minimal satu review selesai.');
            }

            $activeCount = $reviews->whereIn('status', [Review::STATUS_INVITED, Review::STATUS_ACCEPTED])->count();
            if ($activeCount > 0 && ! $confirmActiveInvitations) {
                throw new ReviewBlockedException(
                    "Masih ada {$activeCount} undangan reviewer yang berjalan. Centang konfirmasi untuk tetap mengirim; review yang belum masuk tidak dapat dikirim lagi setelah ronde ditutup.",
                    'confirm_active'
                );
            }

            $now = now();

            $row = EditorRecommendation::create([
                'submission_id'     => $locked->id,
                'review_round_id'   => $round->id,
                'section_editor_id' => $editor->id,
                'recommendation'    => $recommendation,
                'comments_to_eic'   => filled($commentsToEic) ? trim($commentsToEic) : null,
            ]);

            $round->update(['status' => ReviewRound::STATUS_CLOSED, 'closed_at' => $now]);

            $locked->update([
                'status'           => SubmissionStatus::AwaitingDecision,
                'current_stage'    => DeadlineStage::EicDecision->value,
                'stage_entered_at' => $now,
                'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::EicDecision, $now),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $editor->id,
                'action'        => 'recommendation_sent',
                'from_status'   => SubmissionStatus::InReview->value,
                'to_status'     => SubmissionStatus::AwaitingDecision->value,
                'meta'          => ['review_round_id' => $round->id, 'recommendation' => $recommendation, 'active_invitations' => $activeCount],
            ]);

            $this->notifier->recommendationSent($locked, $editor);

            return $row;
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
