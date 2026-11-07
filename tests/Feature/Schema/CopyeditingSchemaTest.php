<?php

use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

it('membuat penugasan copyediting lewat factory pada naskah in_copyediting', function () {
    $copyediting = Copyediting::factory()->create();

    expect($copyediting->status)->toBe(Copyediting::STATUS_ASSIGNED)
        ->and($copyediting->submission->status)->toBe(SubmissionStatus::InCopyediting)
        ->and($copyediting->copyeditor)->not->toBeNull()
        ->and($copyediting->assigner)->not->toBeNull()
        ->and($copyediting->hasAuthorResponded())->toBeFalse()
        ->and($copyediting->submission->copyediting->is($copyediting))->toBeTrue();
});

it('memiliki kolom persetujuan author dan kiriman perbaikan', function () {
    expect(Schema::hasColumns('copyediting', [
        'copyeditor_notes', 'sent_to_author_at', 'author_response',
        'author_response_notes', 'author_responded_at', 'revision_sent_at',
    ]))->toBeTrue();
});

it('menyimpan tiap tahap lewat state factory', function () {
    $sent = Copyediting::factory()->sentToAuthor()->create();
    expect($sent->sent_to_author_at)->not->toBeNull()
        ->and($sent->author_response)->toBeNull();

    $approved = Copyediting::factory()->approvedByAuthor()->create();
    expect($approved->author_response)->toBe(Copyediting::RESPONSE_APPROVED)
        ->and($approved->hasAuthorResponded())->toBeTrue();

    $changes = Copyediting::factory()->changesRequested()->create();
    expect($changes->author_response)->toBe(Copyediting::RESPONSE_CHANGES_REQUESTED)
        ->and($changes->author_response_notes)->not->toBeNull();

    $completed = Copyediting::factory()->completed()->create();
    expect($completed->isCompleted())->toBeTrue()
        ->and($completed->completed_at)->not->toBeNull();
});

it('menolak dua penugasan copyediting untuk satu naskah', function () {
    $copyediting = Copyediting::factory()->create();

    Copyediting::factory()->create(['submission_id' => $copyediting->submission_id]);
})->throws(QueryException::class);

it('menghapus penugasan saat naskah dihapus', function () {
    $copyediting = Copyediting::factory()->create();

    Submission::whereKey($copyediting->submission_id)->delete();

    expect(Copyediting::count())->toBe(0);
});

it('mendaftarkan aksi log copyediting di sisi editorial tetapi tidak di sisi author', function () {
    foreach (['copyedit_assigned', 'copyedit_sent', 'copyedit_author_responded', 'copyedit_revision_sent', 'copyedit_completed'] as $action) {
        expect(SubmissionLog::EDITORIAL_LABELS)->toHaveKey($action)
            ->and(SubmissionLog::AUTHOR_VISIBLE)->not->toHaveKey($action);
    }
});
