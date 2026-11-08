<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-10 08:00:00');

    $this->journal  = Journal::factory()->create();
    $this->se       = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);

    $this->submission = Submission::factory()->submitted()->create([
        'journal_id'        => $this->journal->id,
        'status'            => SubmissionStatus::InReview,
        'current_stage'     => 'reviewer_response',
        'section_editor_id' => $this->se->id,
    ]);
    $this->round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
});

afterEach(fn () => Carbon::setTestNow());

function expiredInvitation(object $test, array $attributes = []): Review
{
    return Review::factory()->create([
        'review_round_id' => $test->round->id,
        'reviewer_id'     => $test->reviewer->id,
        'response_due_at' => now()->subHour(),
        ...$attributes,
    ]);
}

function cancelExpired(): void
{
    test()->artisan('reviews:cancel-expired-invitations')->assertSuccessful();
}

it('membatalkan undangan yang lewat batas jawab atas nama Sistem', function () {
    $review = expiredInvitation($this);

    cancelExpired();

    expect($review->fresh()->status)->toBe(Review::STATUS_CANCELLED);

    $log = SubmissionLog::where('submission_id', $this->submission->id)->where('action', 'reviewer_invitation_expired')->sole();
    expect($log->user_id)->toBeNull()->and($log->description)->toBe($this->reviewer->name);
});

it('memberi tahu reviewer dan Section Editor lewat notifikasi dan email', function () {
    expiredInvitation($this);

    cancelExpired();

    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->reviewer->id, 'type' => 'invitation_expired', 'submission_id' => $this->submission->id]);
    $this->assertDatabaseHas('user_notifications', ['user_id' => $this->se->id, 'type' => 'invitation_expired']);
    Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->reviewer->email));
    Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->se->email));
});

it('tidak menyentuh undangan yang belum jatuh tempo, sudah diterima, atau sudah ditolak', function () {
    $future   = expiredInvitation($this, ['response_due_at' => now()->addDay()]);
    $accepted = Review::factory()->accepted()->create([
        'review_round_id' => $this->round->id, 'reviewer_id' => userWithRole(RoleSlug::Reviewer, $this->journal)->id,
        'response_due_at' => now()->subDay(),
    ]);
    $declined = Review::factory()->declined()->create([
        'review_round_id' => $this->round->id, 'reviewer_id' => userWithRole(RoleSlug::Reviewer, $this->journal)->id,
        'response_due_at' => now()->subDay(),
    ]);

    cancelExpired();

    expect($future->fresh()->status)->toBe(Review::STATUS_INVITED)
        ->and($accepted->fresh()->status)->toBe(Review::STATUS_ACCEPTED)
        ->and($declined->fresh()->status)->toBe(Review::STATUS_DECLINED);
    $this->assertDatabaseMissing('submission_logs', ['action' => 'reviewer_invitation_expired']);
});

it('idempoten: dijalankan dua kali hanya membatalkan dan memberi tahu sekali', function () {
    expiredInvitation($this);

    cancelExpired();
    cancelExpired();

    expect(SubmissionLog::where('action', 'reviewer_invitation_expired')->count())->toBe(1);
    $this->assertDatabaseCount('user_notifications', 2);
});

it('tidak mengubah tahap naskah', function () {
    expiredInvitation($this);

    cancelExpired();

    $fresh = $this->submission->fresh();
    expect($fresh->status)->toBe(SubmissionStatus::InReview)->and($fresh->current_stage)->toBe('reviewer_response');
});

it('tidak membatalkan di jurnal terarsip atau naskah yang tidak lagi dalam review', function () {
    $review = expiredInvitation($this);
    $this->submission->update(['status' => SubmissionStatus::Withdrawn]);

    cancelExpired();

    expect($review->fresh()->status)->toBe(Review::STATUS_INVITED);

    $this->submission->update(['status' => SubmissionStatus::InReview]);
    $this->journal->update(['status' => Journal::STATUS_ARCHIVED]);

    cancelExpired();

    expect($review->fresh()->status)->toBe(Review::STATUS_INVITED);
});

it('tidak menampilkan pembatalan otomatis kepada author', function () {
    expiredInvitation($this);

    cancelExpired();

    expect(SubmissionLog::visibleToAuthor()->where('action', 'reviewer_invitation_expired')->exists())->toBeFalse();
});

it('memberi tahu EIC bila naskah tidak punya Section Editor', function () {
    $eic = userWithRole(RoleSlug::Eic, $this->journal);
    $this->submission->update(['section_editor_id' => null]);
    expiredInvitation($this);

    cancelExpired();

    $this->assertDatabaseHas('user_notifications', ['user_id' => $eic->id, 'type' => 'invitation_expired']);
});
