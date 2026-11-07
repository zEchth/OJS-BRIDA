<?php

use App\Models\Review;
use App\Models\ReviewRevision;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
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
