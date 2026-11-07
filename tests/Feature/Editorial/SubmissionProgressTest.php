<?php

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Support\SubmissionProgress;

function logStatus(Submission $submission, string $from, string $to): void
{
    SubmissionLog::factory()->for($submission)->create(['from_status' => $from, 'to_status' => $to]);
}

it('menandai tahap selesai, berjalan, dan akan datang', function () {
    $submission = Submission::factory()->create(['status' => SubmissionStatus::AwaitingDecision]);
    logStatus($submission, 'submitted', 'in_review');
    logStatus($submission, 'in_review', 'awaiting_decision');

    $progress = SubmissionProgress::for($submission);

    expect(collect($progress['stages'])->pluck('state', 'key')->all())->toBe([
        'submitted'   => 'done', 'review' => 'done', 'decision' => 'current', 'revision' => 'upcoming',
        'copyediting' => 'upcoming', 'production' => 'upcoming', 'published' => 'upcoming',
    ])->and($progress['rollbackFrom'])->toBeNull();
});

it('menandai tahap yang ditinggalkan saat alur mundur ke review ulang', function () {
    $submission = Submission::factory()->create(['status' => SubmissionStatus::InReview]);
    logStatus($submission, 'submitted', 'in_review');
    logStatus($submission, 'in_review', 'awaiting_decision');
    logStatus($submission, 'awaiting_decision', 'revision_required');
    logStatus($submission, 'revision_required', 'revision_submitted');
    logStatus($submission, 'revision_submitted', 'in_review');

    $progress = SubmissionProgress::for($submission);
    $states   = collect($progress['stages'])->pluck('state', 'key');

    expect($states['review'])->toBe('current')
        ->and($states['decision'])->toBe('abandoned')
        ->and($states['revision'])->toBe('abandoned')
        ->and($states['copyediting'])->toBe('upcoming')
        ->and($progress['rollbackFrom'])->toBe(3)
        ->and($progress['rollbackLabel'])->toBe('Kembali ke Review dari Revisi');
});

it('menandai tahap berhenti dan keterangan akhir untuk naskah yang ditolak', function () {
    $submission = Submission::factory()->create(['status' => SubmissionStatus::Rejected]);
    logStatus($submission, 'submitted', 'in_review');
    logStatus($submission, 'in_review', 'rejected');

    $progress = SubmissionProgress::for($submission);

    expect($progress['terminal']['tone'])->toBe('bad')
        ->and(collect($progress['stages'])->firstWhere('key', 'review')['state'])->toBe('stopped');
});
