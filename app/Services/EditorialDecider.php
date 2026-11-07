<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\EditorialDecision;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan EIC sesudah review. Satu transaksi dengan baris naskah terkunci: dua EIC (atau dua klik)
 * serentak tidak bisa membuat keputusan atau log ganda; yang kedua mendapat `false`.
 */
class EditorialDecider
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @param  list<int>  $forwardReviewIds  review yang komentarnya untuk author diteruskan
     * @param  list<int>  $forwardFileIds  lampiran (milik review yang diteruskan) yang terlihat author
     * @return bool false bila naskah sudah diputuskan (sudah bukan `in_review`/`awaiting_decision`)
     *
     * @throws ReviewBlockedException bila EIC tidak berhak atau masukan tidak valid
     */
    public function decide(
        Submission $submission,
        User $eic,
        string $decision,
        string $commentsToAuthor,
        ?string $internalNotes,
        array $forwardReviewIds,
        array $forwardFileIds,
        bool $confirmWithoutRecommendation,
        ?Carbon $revisionDueDate = null,
    ): bool {
        return DB::transaction(function () use ($submission, $eic, $decision, $commentsToAuthor, $internalNotes, $forwardReviewIds, $forwardFileIds, $confirmWithoutRecommendation, $revisionDueDate): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [SubmissionStatus::InReview, SubmissionStatus::AwaitingDecision], true)) {
                return false;
            }

            $this->guardEic($locked, $eic);

            $round = $locked->reviewRounds()->reorder('round_number', 'desc')->lockForUpdate()->first();

            $withoutRecommendation = $round === null || ! $round->recommendations()->exists();
            if ($withoutRecommendation && ! $confirmWithoutRecommendation) {
                throw new ReviewBlockedException(
                    'Section Editor belum mengirim rekomendasi untuk naskah ini. Centang konfirmasi untuk tetap memutuskan; ronde review akan ditutup.',
                    'confirm_without_recommendation'
                );
            }

            $this->applyForwarding($round, $forwardReviewIds, $forwardFileIds);

            $now = now();

            if ($round !== null && $round->isOpen()) {
                $round->update(['status' => ReviewRound::STATUS_CLOSED, 'closed_at' => $now]);
            }

            $isRevision = in_array($decision, [EditorialDecision::MINOR_REVISION, EditorialDecision::MAJOR_REVISION], true);
            $next       = match (true) {
                $decision === EditorialDecision::ACCEPT => SubmissionStatus::InCopyediting,
                $isRevision                             => SubmissionStatus::RevisionRequired,
                default                                 => SubmissionStatus::Rejected,
            };
            $from = $locked->status;

            $locked->update(match (true) {
                $decision === EditorialDecision::ACCEPT => [
                    'status'           => $next,
                    'current_stage'    => DeadlineStage::Copyediting->value,
                    'stage_entered_at' => $now,
                    'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::Copyediting, $now),
                ],
                $isRevision => [
                    'status'           => $next,
                    'current_stage'    => DeadlineStage::Revision->value,
                    'stage_entered_at' => $now,
                    'due_at'           => $revisionDueDate,
                ],
                default => ['status' => $next, 'current_stage' => null, 'due_at' => null],
            });

            $record = EditorialDecision::create([
                'submission_id'      => $locked->id,
                'review_round_id'    => $round?->id,
                'editor_id'          => $eic->id,
                'decision_stage'     => EditorialDecision::STAGE_REVIEW,
                'decision'           => $decision,
                'comments_to_author' => trim($commentsToAuthor),
                'internal_notes'     => filled($internalNotes) ? trim($internalNotes) : null,
                'decided_at'         => $now,
            ]);

            if ($isRevision) {
                SubmissionRevision::create([
                    'submission_id'         => $locked->id,
                    'editorial_decision_id' => $record->id,
                    'revision_number'       => ($locked->revisions()->max('revision_number') ?? 0) + 1,
                    'status'                => SubmissionRevision::STATUS_AWAITING_AUTHOR,
                    'due_date'              => $revisionDueDate,
                ]);
            }

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $eic->id,
                'action'        => 'decision_made',
                'from_status'   => $from->value,
                'to_status'     => $next->value,
                'meta'          => [
                    'decision'               => $decision,
                    'review_round_id'        => $round?->id,
                    'without_recommendation' => $withoutRecommendation,
                    'forwarded_reviews'      => count($forwardReviewIds),
                    'forwarded_files'        => count($forwardFileIds),
                    'revision_due_date'      => $revisionDueDate?->toDateString(),
                ],
            ]);

            if ($isRevision) {
                $this->notifier->revisionRequested($locked, $decision, $revisionDueDate);
            } else {
                $this->notifier->decisionMade($locked, $decision);
            }

            return true;
        });
    }

    /**
     * Menandai review dan lampiran yang diteruskan ke author. Hanya review selesai di ronde ini, dan
     * lampiran yang tercantum di versi terakhir review yang diteruskan; selainnya ditolak.
     *
     * @param  list<int>  $reviewIds
     * @param  list<int>  $fileIds
     */
    private function applyForwarding(?ReviewRound $round, array $reviewIds, array $fileIds): void
    {
        if ($round === null) {
            if ($reviewIds !== [] || $fileIds !== []) {
                throw new ReviewBlockedException('Tidak ada review untuk diteruskan ke author.', 'forward_review_ids');
            }

            return;
        }

        $reviews = $round->reviews()->with(['revisions', 'files'])->lockForUpdate()->get();
        $allowed = $reviews->where('status', Review::STATUS_COMPLETED)->keyBy('id');

        if (collect($reviewIds)->contains(fn (int $id) => ! $allowed->has($id))) {
            throw new ReviewBlockedException('Review yang dipilih tidak dapat diteruskan ke author.', 'forward_review_ids');
        }

        $forwarded    = $allowed->only($reviewIds);
        $allowedFiles = $forwarded->flatMap(fn (Review $review) => $review->currentFiles())->keyBy('id');

        if (collect($fileIds)->contains(fn (int $id) => ! $allowedFiles->has($id))) {
            throw new ReviewBlockedException('Lampiran yang dipilih hanya boleh dari review yang diteruskan ke author.', 'forward_file_ids');
        }

        Review::whereIn('id', $reviews->pluck('id'))->update(['forward_to_author' => false]);
        Review::whereIn('id', $reviewIds)->update(['forward_to_author' => true]);

        SubmissionFile::whereIn('review_id', $reviews->pluck('id'))->update(['visible_to_author' => false]);
        SubmissionFile::whereIn('id', $fileIds)->update(['visible_to_author' => true]);
    }

    /** Penjaga yang diulang di dalam transaksi: peran EIC masih aktif dan EIC bukan penulis naskah. */
    private function guardEic(Submission $submission, User $eic): void
    {
        if (! $eic->fresh()?->hasRole(RoleSlug::Eic, $submission->journal) || $submission->isWrittenBy($eic)) {
            throw new ReviewBlockedException('Anda tidak berhak memutuskan naskah ini.');
        }
    }
}
