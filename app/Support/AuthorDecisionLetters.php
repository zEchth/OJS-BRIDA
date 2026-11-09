<?php

namespace App\Support;

use App\Models\EditorialDecision;
use App\Models\Review;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Isi keputusan EIC sesudah review sebagaimana boleh dilihat author. Dibangun dari kolom yang dipilih
 * eksplisit: tidak memuat reviewer, komentar rahasia untuk editor, catatan internal, maupun rekomendasi.
 * Reviewer hanya muncul sebagai "Reviewer N" dan lampiran diunduh dengan nama netral.
 */
class AuthorDecisionLetters
{
    public const LABELS = [
        EditorialDecision::ACCEPT         => 'Diterima',
        EditorialDecision::REJECT         => 'Ditolak',
        EditorialDecision::MINOR_REVISION => 'Revisi minor',
        EditorialDecision::MAJOR_REVISION => 'Revisi major',
    ];

    /**
     * Keputusan sesudah review, terbaru dulu.
     *
     * @return Collection<int, array{id: int, decision: string, label: string, decided_at: Carbon, letter: ?string, due_date: ?Carbon, comments: list<array{label: string, text: string, files: list<array{id: int, name: string}>}>}>
     */
    public static function for(Submission $submission): Collection
    {
        return EditorialDecision::query()
            ->where('submission_id', $submission->id)
            ->where('decision_stage', EditorialDecision::STAGE_REVIEW)
            ->latest('id')
            ->with('revision:id,editorial_decision_id,status,due_date')
            ->get(['id', 'review_round_id', 'decision', 'comments_to_author', 'decided_at'])
            ->map(fn (EditorialDecision $decision) => [
                'id'         => $decision->id,
                'decision'   => $decision->decision,
                'label'      => self::LABELS[$decision->decision] ?? $decision->decision,
                'decided_at' => $decision->decided_at,
                'letter'     => $decision->comments_to_author,
                'comments'   => self::comments($decision),
                'due_date'   => $decision->revision?->status === SubmissionRevision::STATUS_AWAITING_AUTHOR ? $decision->revision->due_date : null,
            ]);
    }

    /**
     * Nama unduhan netral untuk lampiran review yang diteruskan, atau null bila berkas itu tidak
     * termasuk yang boleh dilihat author pada naskah ini.
     */
    public static function downloadName(Submission $submission, SubmissionFile $file): ?string
    {
        foreach (self::for($submission) as $letter) {
            foreach ($letter['comments'] as $comment) {
                foreach ($comment['files'] as $candidate) {
                    if ($candidate['id'] === $file->id) {
                        return $candidate['name'].'.'.pathinfo($file->file_name, PATHINFO_EXTENSION);
                    }
                }
            }
        }

        return null;
    }

    /**
     * @return list<array{label: string, text: string, files: list<array{id: int, name: string}>}>
     */
    private static function comments(EditorialDecision $decision): array
    {
        if ($decision->review_round_id === null) {
            return [];
        }

        return Review::query()
            ->where('review_round_id', $decision->review_round_id)
            ->where('status', Review::STATUS_COMPLETED)
            ->where('forward_to_author', true)
            ->orderBy('id')
            ->with(['files' => fn ($query) => $query->where('visible_to_author', true), 'revisions'])
            ->get(['id', 'review_round_id', 'status', 'comments_to_author'])
            ->values()
            ->map(function (Review $review, int $index): array {
                $label = 'Reviewer '.($index + 1);

                return [
                    'label' => $label,
                    'text'  => (string) $review->comments_to_author,
                    'files' => $review->currentFiles()
                        ->where('visible_to_author', true)
                        ->values()
                        ->map(fn (SubmissionFile $file, int $i) => ['id' => $file->id, 'name' => "Lampiran {$label} ".($i + 1)])
                        ->all(),
                ];
            })
            ->all();
    }
}
