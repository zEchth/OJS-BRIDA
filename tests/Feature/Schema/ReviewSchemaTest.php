<?php

use App\Models\EditorialDecision;
use App\Models\EditorRecommendation;
use App\Models\Review;
use App\Models\ReviewRevision;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionRevision;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('membuat ronde dan review lewat factory dengan setiap status', function (string $state) {
    $review = Review::factory()->{$state}()->create();

    expect($review->status)->toBe($state)
        ->and($review->round->isOpen())->toBeTrue()
        ->and($review->reviewer)->not->toBeNull()
        ->and($review->inviter)->not->toBeNull();
})->with(['accepted', 'declined', 'cancelled', 'completed']);

it('menyimpan review selesai dengan rekomendasi dan komentar', function () {
    $review = Review::factory()->completed()->create();

    expect($review->recommendation)->toBe('minor_revision')
        ->and($review->submitted_at)->not->toBeNull()
        ->and($review->deadline)->not->toBeNull();
});

it('menghubungkan ronde ke naskah berurutan menurut nomor ronde', function () {
    $submission = Submission::factory()->submitted()->create();
    ReviewRound::factory()->create(['submission_id' => $submission->id, 'round_number' => 2]);
    ReviewRound::factory()->create(['submission_id' => $submission->id, 'round_number' => 1]);

    expect($submission->reviewRounds->pluck('round_number')->all())->toBe([1, 2]);
});

it('menolak dua review untuk reviewer yang sama di ronde yang sama', function () {
    $review = Review::factory()->create();

    Review::factory()->create(['review_round_id' => $review->review_round_id, 'reviewer_id' => $review->reviewer_id]);
})->throws(QueryException::class);

it('menyimpan riwayat versi review dengan snapshot lampiran dan menolak nomor versi ganda', function () {
    $review = Review::factory()->completed()->create();
    ReviewRevision::factory()->create(['review_id' => $review->id, 'files' => [['id' => 1, 'file_name' => 'anotasi.pdf', 'file_size' => 100]]]);
    ReviewRevision::factory()->create(['review_id' => $review->id, 'version_number' => 2]);

    expect($review->revisions->pluck('version_number')->all())->toBe([1, 2])
        ->and($review->revisions->first()->files[0]['file_name'])->toBe('anotasi.pdf');

    expect(fn () => ReviewRevision::factory()->create(['review_id' => $review->id, 'version_number' => 2]))
        ->toThrow(QueryException::class);
});

it('menghapus riwayat versi saat review dihapus', function () {
    $revision = ReviewRevision::factory()->create();

    $revision->review->delete();

    expect(DB::table('review_revisions')->count())->toBe(0);
});

it('mengaitkan lampiran ke review, tidak terlihat author secara bawaan, dan melepas kaitan saat review dihapus', function () {
    $review = Review::factory()->completed()->create();
    $file   = SubmissionFile::factory()->create([
        'submission_id' => $review->round->submission_id,
        'review_id'     => $review->id,
        'file_stage'    => 'review',
        'file_type'     => 'review_attachment',
    ]);

    expect($file->review->is($review))->toBeTrue()
        ->and($review->files)->toHaveCount(1)
        ->and($file->fresh()->visible_to_author)->toBeFalse();

    $review->delete();

    expect($file->fresh()->review_id)->toBeNull();
});

it('menyimpan rekomendasi Section Editor dengan nilai minor atau major revision', function (string $recommendation) {
    $recommendationRow = EditorRecommendation::factory()->create(['recommendation' => $recommendation]);

    expect($recommendationRow->fresh()->recommendation)->toBe($recommendation)
        ->and($recommendationRow->round->submission_id)->toBe($recommendationRow->submission_id)
        ->and($recommendationRow->submission->recommendations)->toHaveCount(1)
        ->and($recommendationRow->round->recommendations)->toHaveCount(1);
})->with(EditorRecommendation::RECOMMENDATIONS);

it('menyimpan keputusan EIC sesudah review dan merelasikannya ke ronde dan revisi', function (string $decision) {
    $submission = Submission::factory()->submitted()->create();
    $round      = ReviewRound::factory()->closed()->create(['submission_id' => $submission->id]);

    $stored = EditorialDecision::factory()->create([
        'submission_id'   => $submission->id,
        'review_round_id' => $round->id,
        'decision_stage'  => EditorialDecision::STAGE_REVIEW,
        'decision'        => $decision,
    ]);

    expect($stored->fresh()->decision)->toBe($decision)
        ->and($stored->round->is($round))->toBeTrue()
        ->and($submission->editorialDecisions)->toHaveCount(1);
})->with(EditorialDecision::REVIEW_DECISIONS);

it('membuat revisi naskah satu per keputusan dengan nomor revisi unik per naskah', function () {
    $revision = SubmissionRevision::factory()->create();

    expect($revision->status)->toBe(SubmissionRevision::STATUS_AWAITING_AUTHOR)
        ->and($revision->needs_re_review)->toBeNull()
        ->and($revision->decision->revision->is($revision))->toBeTrue()
        ->and($revision->submission->revisions)->toHaveCount(1);

    expect(fn () => SubmissionRevision::factory()->create([
        'submission_id'         => $revision->submission_id,
        'editorial_decision_id' => $revision->editorial_decision_id,
        'revision_number'       => 2,
    ]))->toThrow(QueryException::class);

    expect(fn () => SubmissionRevision::factory()->create([
        'submission_id'   => $revision->submission_id,
        'revision_number' => 1,
    ]))->toThrow(QueryException::class);
});

it('menautkan berkas revisi ke revisi naskah', function () {
    $revision = SubmissionRevision::factory()->submitted()->create();
    SubmissionFile::factory()->create(['submission_id' => $revision->submission_id, 'revision_id' => $revision->id, 'file_stage' => 'revision']);

    expect($revision->files)->toHaveCount(1);
});

it('menandai review yang komentarnya diteruskan ke author, bawaannya tidak diteruskan', function () {
    $review = Review::factory()->completed()->create();

    expect($review->fresh()->forward_to_author)->toBeFalse();

    $review->update(['forward_to_author' => true]);

    expect($review->fresh()->forward_to_author)->toBeTrue();
});
