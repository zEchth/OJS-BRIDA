<?php

use App\Enums\SubmissionStatus;

it('mengizinkan author menarik naskah sebelum diterima', function (SubmissionStatus $status) {
    expect($status->canBeWithdrawnByAuthor())->toBeTrue()
        ->and($status->canBeTerminated())->toBeFalse();
})->with([
    SubmissionStatus::Draft,
    SubmissionStatus::Submitted,
    SubmissionStatus::ReturnedForFix,
    SubmissionStatus::InReview,
    SubmissionStatus::AwaitingDecision,
    SubmissionStatus::RevisionRequired,
    SubmissionStatus::RevisionSubmitted,
]);

it('menolak penarikan author setelah diterima atau berstatus akhir', function (SubmissionStatus $status) {
    expect($status->canBeWithdrawnByAuthor())->toBeFalse();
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
        'returned_for_fix',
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
        'returned_for_fix',
        'in_review',
        'awaiting_decision',
        'revision_required',
        'revision_submitted',
    ]);
});

it('mengizinkan pengembalian hanya pada screening, lalu kirim ulang, tolak, atau tarik', function () {
    expect(SubmissionStatus::Submitted->canTransitionTo(SubmissionStatus::ReturnedForFix))->toBeTrue()
        ->and(SubmissionStatus::ReturnedForFix->allowedNext())->toBe([SubmissionStatus::Submitted, SubmissionStatus::DeskRejected, SubmissionStatus::Withdrawn])
        ->and(SubmissionStatus::InReview->canTransitionTo(SubmissionStatus::ReturnedForFix))->toBeFalse();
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

it('mengizinkan penghentian oleh editor hanya untuk naskah diterima yang belum terbit', function (SubmissionStatus $status) {
    expect($status->canBeTerminated())->toBeTrue()
        ->and($status->canTransitionTo(SubmissionStatus::Withdrawn))->toBeTrue();
})->with([SubmissionStatus::InCopyediting, SubmissionStatus::InProduction, SubmissionStatus::Scheduled]);

it('menolak penghentian artikel terbit dan naskah yang belum diterima', function (SubmissionStatus $status) {
    expect($status->canBeTerminated())->toBeFalse();
})->with([SubmissionStatus::Published, SubmissionStatus::Draft, SubmissionStatus::Submitted, SubmissionStatus::InReview, SubmissionStatus::Rejected, SubmissionStatus::Withdrawn]);
