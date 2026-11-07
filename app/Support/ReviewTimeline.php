<?php

namespace App\Support;

use App\Models\EditorialDecision;
use App\Models\EditorRecommendation;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mengelompokkan seluruh aktivitas review sebuah naskah per ronde untuk halaman editorial:
 * reviewer, percakapan (review, rekomendasi Section Editor, keputusan EIC) dan revisi author.
 * Percakapan dan revisi sengaja dipisah agar editor tidak mencampur diskusi dengan berkas revisi.
 */
class ReviewTimeline
{
    /** @var array<string, string> */
    public const RECOMMENDATION_LABELS = ['accept' => 'Terima', 'minor_revision' => 'Revisi minor', 'major_revision' => 'Revisi major', 'reject' => 'Tolak'];

    /** @var array<string, string> Nada <x-badge> per rekomendasi/keputusan. */
    public const TONES = ['accept' => 'ok', 'minor_revision' => 'info', 'major_revision' => 'warn', 'reject' => 'bad'];

    public const ENTRY_REVIEW = 'review';

    public const ENTRY_RECOMMENDATION = 'recommendation';

    public const ENTRY_DECISION = 'decision';

    /**
     * @param  Collection<int, Review>  $reviews  Semua review naskah (dengan reviewer, revisions, files, round).
     * @param  bool  $includeDecisions  Keputusan EIC (termasuk catatan internal) hanya untuk EIC.
     * @return Collection<int, array{
     *     round: ReviewRound,
     *     isCurrent: bool,
     *     reviews: Collection<int, Review>,
     *     discussion: Collection<int, array{type: string, at: Carbon, model: Review|EditorRecommendation|EditorialDecision}>,
     *     revisions: Collection<int, SubmissionRevision>,
     *     trigger: ?SubmissionRevision
     * }>
     */
    public static function build(Submission $submission, Collection $reviews, bool $includeDecisions): Collection
    {
        $rounds    = $submission->reviewRounds()->get();
        $currentId = $rounds->last()?->id;

        $recommendations = $submission->recommendations()->with('sectionEditor:id,name')->get()->groupBy('review_round_id');

        $decisions = EditorialDecision::query()
            ->where('submission_id', $submission->id)
            ->where('decision_stage', EditorialDecision::STAGE_REVIEW)
            ->with(['editor:id,name', 'revision.files', 'revision.checker:id,name', 'revision.decision'])
            ->get()
            ->groupBy('review_round_id');

        return $rounds->map(function (ReviewRound $round) use ($reviews, $recommendations, $decisions, $includeDecisions, $currentId): array {
            $roundReviews   = $reviews->where('review_round_id', $round->id)->values();
            $roundDecisions = $decisions->get($round->id, collect());

            $entries = $roundReviews
                ->filter(fn (Review $review) => $review->status === Review::STATUS_COMPLETED && $review->submitted_at !== null)
                ->map(fn (Review $review) => ['type' => self::ENTRY_REVIEW, 'at' => $review->submitted_at, 'model' => $review])
                ->concat($recommendations->get($round->id, collect())
                    ->map(fn (EditorRecommendation $rec) => ['type' => self::ENTRY_RECOMMENDATION, 'at' => $rec->created_at, 'model' => $rec]));

            if ($includeDecisions) {
                $entries = $entries->concat($roundDecisions
                    ->map(fn (EditorialDecision $decision) => ['type' => self::ENTRY_DECISION, 'at' => $decision->decided_at, 'model' => $decision]));
            }

            return [
                'round'      => $round,
                'isCurrent'  => $round->id === $currentId,
                'reviews'    => $roundReviews,
                'discussion' => $entries->sortBy(fn (array $entry) => $entry['at']->getTimestamp())->values(),
                'revisions'  => $roundDecisions
                    ->map(fn (EditorialDecision $decision) => $decision->revision)
                    ->filter(fn (?SubmissionRevision $revision) => $revision !== null
                        && in_array($revision->status, [SubmissionRevision::STATUS_SUBMITTED, SubmissionRevision::STATUS_CHECKED], true))
                    ->sortBy('revision_number')
                    ->values(),
                'trigger' => $round->triggeringRevision(),
            ];
        })->values();
    }
}
