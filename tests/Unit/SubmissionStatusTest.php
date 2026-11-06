<?php

use App\Enums\SubmissionStatus;

it('mengizinkan author menarik naskah sebelum diterima', function (SubmissionStatus $status) {
    expect($status->canTransitionTo(SubmissionStatus::Withdrawn))->toBeTrue();
})->with([
    SubmissionStatus::Draft,
    SubmissionStatus::Submitted,
    SubmissionStatus::InReview,
    SubmissionStatus::AwaitingDecision,
    SubmissionStatus::RevisionRequired,
    SubmissionStatus::RevisionSubmitted,
]);

it('menolak penarikan naskah setelah diterima atau berstatus akhir', function (SubmissionStatus $status) {
    expect($status->canTransitionTo(SubmissionStatus::Withdrawn))->toBeFalse();
})->with([
    SubmissionStatus::InCopyediting,
    SubmissionStatus::InProduction,
    SubmissionStatus::Scheduled,
    SubmissionStatus::Published,
    SubmissionStatus::DeskRejected,
    SubmissionStatus::Rejected,
    SubmissionStatus::Withdrawn,
]);

it('menurunkan daftar naskah berjalan dari case enum', function () {
    expect(SubmissionStatus::active())->toBe([
        'submitted',
        'in_review',
        'awaiting_decision',
        'revision_required',
        'revision_submitted',
        'in_copyediting',
        'in_production',
        'scheduled',
    ]);
});

it('menurunkan daftar pipeline editorial dari case enum', function () {
    expect(SubmissionStatus::pipeline())->toBe([
        'submitted',
        'in_review',
        'awaiting_decision',
        'revision_required',
        'revision_submitted',
    ]);
});

it('menjadikan status akhir sebagai status tanpa transisi', function () {
    $finals = array_filter(SubmissionStatus::cases(), fn (SubmissionStatus $status) => $status->isFinal());

    expect(array_values($finals))->toBe([
        SubmissionStatus::DeskRejected,
        SubmissionStatus::Rejected,
        SubmissionStatus::Published,
        SubmissionStatus::Withdrawn,
    ]);
});
