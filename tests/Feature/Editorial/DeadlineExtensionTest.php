<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-10 08:00:00');

    $this->journal = Journal::factory()->create();
    $this->se      = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
    $this->author  = User::factory()->create();
});

afterEach(fn () => Carbon::setTestNow());

function extensionSubmission(object $test, SubmissionStatus $status, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create([
        'journal_id'        => $test->journal->id,
        'author_id'         => $test->author->id,
        'status'            => $status,
        'section_editor_id' => $test->se->id,
        'current_stage'     => null,
        'due_at'            => null,
        ...$attributes,
    ]);
}

function extend(Submission $submission, ?User $as, array $data)
{
    return test()->actingAs($as)->post(route('journal.editorial.deadlines.extend', [$submission->journal, $submission]), $data);
}

function acceptedReviewFor(object $test, Submission $submission, ?User $reviewer = null): Review
{
    $reviewer ??= userWithRole(RoleSlug::Reviewer, $test->journal);
    $round = ReviewRound::factory()->create(['submission_id' => $submission->id]);

    return Review::factory()->accepted()->create([
        'review_round_id' => $round->id, 'reviewer_id' => $reviewer->id, 'deadline' => now()->addDays(3),
    ]);
}

describe('review', function () {
    it('memperpanjang tenggat review, mencatat jejak, dan memberi tahu reviewer tanpa alasan', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InReview);
        $review     = acceptedReviewFor($this, $submission);
        $old        = $review->deadline->copy();

        extend($submission, $this->se, ['target' => 'review', 'review_id' => $review->id, 'new_due_date' => '2026-12-01', 'reason' => 'Reviewer sakit'])
            ->assertSessionHasNoErrors()->assertRedirect();

        expect($review->fresh()->deadline->toDateString())->toBe('2026-12-01');

        $this->assertDatabaseHas('deadline_extensions', [
            'submission_id' => $submission->id, 'review_id' => $review->id, 'stage' => 'review',
            'reason'        => 'Reviewer sakit', 'extended_by' => $this->se->id, 'old_due_at' => $old,
        ]);
        expect(SubmissionLog::where('submission_id', $submission->id)->where('action', 'deadline_extended')->count())->toBe(1);

        $notification = DB::table('user_notifications')->where('user_id', $review->reviewer_id)->where('type', 'deadline_extended')->first();
        expect($notification)->not->toBeNull()->and($notification->message)->not->toContain('Reviewer sakit');
        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($review->reviewer->email));
        expect(DB::table('user_notifications')->where('user_id', $this->se->id)->where('type', 'deadline_extended')->count())->toBe(0);
    });

    it('menggeser tenggat tahap review naskah ke tenggat reviewer terdekat', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InReview, ['current_stage' => 'review', 'due_at' => now()->subDay()]);
        $late       = acceptedReviewFor($this, $submission);
        $late->update(['deadline' => now()->subDay()]);
        $other = Review::factory()->accepted()->create(['review_round_id' => $late->review_round_id, 'deadline' => now()->addDays(9)]);

        extend($submission, $this->se, ['target' => 'review', 'review_id' => $late->id, 'new_due_date' => '2026-11-14', 'reason' => 'x'])->assertSessionHasNoErrors();

        expect($submission->fresh()->due_at->toDateString())->toBe('2026-11-14')
            ->and($other->fresh()->deadline->isFuture())->toBeTrue();
    });

    it('memberi tahu Section Editor juga bila EIC yang memperpanjang', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InReview);
        $review     = acceptedReviewFor($this, $submission);

        extend($submission, $this->eic, ['target' => 'review', 'review_id' => $review->id, 'new_due_date' => '2026-12-01', 'reason' => 'Permintaan'])
            ->assertSessionHasNoErrors();

        expect(DB::table('user_notifications')->where('user_id', $this->se->id)->where('type', 'deadline_extended')->count())->toBe(1);
    });

    it('menolak review milik naskah lain atau yang belum diterima', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InReview);
        $other      = extensionSubmission($this, SubmissionStatus::InReview);
        $foreign    = acceptedReviewFor($this, $other);

        extend($submission, $this->se, ['target' => 'review', 'review_id' => $foreign->id, 'new_due_date' => '2026-12-01', 'reason' => 'x'])
            ->assertSessionHasErrors('new_due_date');

        $invited = Review::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $submission->id])->id]);
        extend($submission, $this->se, ['target' => 'review', 'review_id' => $invited->id, 'new_due_date' => '2026-12-01', 'reason' => 'x'])
            ->assertSessionHasErrors('new_due_date');

        $this->assertDatabaseCount('deadline_extensions', 0);
    });

    it('menghitung ulang pengingat dari tenggat baru', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InReview);
        $review     = acceptedReviewFor($this, $submission);
        $review->update(['deadline' => now()->subDay()]);

        $this->artisan('reminders:send-deadline')->assertSuccessful();
        extend($submission, $this->se, ['target' => 'review', 'review_id' => $review->id, 'new_due_date' => '2026-11-12', 'reason' => 'x'])->assertSessionHasNoErrors();
        $this->artisan('reminders:send-deadline')->assertSuccessful();

        expect(DB::table('reminder_logs')->where('user_id', $review->reviewer_id)->where('reminder_type', 'before_due')->count())->toBe(1);
    });
});

describe('revisi, copyediting, production', function () {
    it('memperpanjang tenggat revisi author dan tenggat tahap naskah', function () {
        $submission = extensionSubmission($this, SubmissionStatus::RevisionRequired, ['current_stage' => 'revision', 'due_at' => now()->addDays(5)]);
        $revision   = SubmissionRevision::factory()->create(['submission_id' => $submission->id, 'due_date' => now()->addDays(5)]);

        extend($submission, $this->se, ['target' => 'revision', 'new_due_date' => '2026-12-05', 'reason' => 'Data tambahan'])
            ->assertSessionHasNoErrors();

        expect($revision->fresh()->due_date->toDateString())->toBe('2026-12-05')
            ->and($submission->fresh()->due_at->toDateString())->toBe('2026-12-05');
        $this->assertDatabaseHas('deadline_extensions', ['revision_id' => $revision->id, 'stage' => 'revision']);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->author->id, 'type' => 'deadline_extended']);
    });

    it('tidak menampilkan alasan perpanjangan kepada author', function () {
        $submission = extensionSubmission($this, SubmissionStatus::RevisionRequired, ['current_stage' => 'revision', 'due_at' => now()->addDays(5)]);
        SubmissionRevision::factory()->create(['submission_id' => $submission->id, 'due_date' => now()->addDays(5)]);

        extend($submission, $this->se, ['target' => 'revision', 'new_due_date' => '2026-12-05', 'reason' => 'ALASAN-INTERNAL-RAHASIA']);

        $this->actingAs($this->author)->get(route('submissions.show', $submission))->assertOk()->assertDontSee('ALASAN-INTERNAL-RAHASIA');
        expect(SubmissionLog::visibleToAuthor()->where('action', 'deadline_extended')->exists())->toBeFalse()
            ->and(DB::table('user_notifications')->where('user_id', $this->author->id)->value('message'))->not->toContain('ALASAN-INTERNAL-RAHASIA');
    });

    it('memperpanjang tenggat copyediting dan memberi tahu Copy Editor', function () {
        $copyeditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
        $submission = extensionSubmission($this, SubmissionStatus::InCopyediting, ['current_stage' => 'copyediting', 'due_at' => now()->addDays(4)]);
        $task       = Copyediting::factory()->create(['submission_id' => $submission->id, 'copyeditor_id' => $copyeditor->id, 'due_date' => now()->addDays(4)]);

        extend($submission, $this->eic, ['target' => 'copyediting', 'new_due_date' => '2026-12-10', 'reason' => 'Naskah panjang'])
            ->assertSessionHasNoErrors();

        expect($task->fresh()->due_date->toDateString())->toBe('2026-12-10')
            ->and($submission->fresh()->due_at->toDateString())->toBe('2026-12-10');
        $this->assertDatabaseHas('user_notifications', ['user_id' => $copyeditor->id, 'type' => 'deadline_extended']);
        $this->assertDatabaseHas('deadline_extensions', ['copyediting_id' => $task->id]);
    });

    it('memperpanjang tenggat production dan memberi tahu Section Editor bila EIC yang bertindak', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InProduction, ['current_stage' => 'production', 'due_at' => now()->addDays(2)]);

        extend($submission, $this->eic, ['target' => 'production', 'new_due_date' => '2026-12-01', 'reason' => 'Menunggu galley'])
            ->assertSessionHasNoErrors();

        expect($submission->fresh()->due_at->toDateString())->toBe('2026-12-01');
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->se->id, 'type' => 'deadline_extended']);
    });
});

describe('validasi', function () {
    beforeEach(function () {
        $this->submission = extensionSubmission($this, SubmissionStatus::InProduction, ['current_stage' => 'production', 'due_at' => Carbon::parse('2026-11-20 23:59:59')]);
    });

    it('menolak tanggal yang tidak lebih lambat dari tenggat saat ini', function () {
        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-11-20', 'reason' => 'x'])->assertSessionHasErrors('new_due_date');
        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-11-15', 'reason' => 'x'])->assertSessionHasErrors('new_due_date');
        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-11-09', 'reason' => 'x'])->assertSessionHasErrors('new_due_date');
    });

    it('mewajibkan alasan dan target yang dikenal', function () {
        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-12-01'])->assertSessionHasErrors('reason');
        extend($this->submission, $this->se, ['target' => 'lain', 'new_due_date' => '2026-12-01', 'reason' => 'x'])->assertSessionHasErrors('target');
        $this->assertDatabaseCount('deadline_extensions', 0);
    });

    it('menghormati batas perpanjangan tahap', function () {
        DB::table('journal_stage_deadlines')->insert([
            'journal_id'                  => $this->journal->id, 'stage' => 'production', 'duration_days' => 14, 'reminder_days_before' => 3,
            'overdue_reminder_every_days' => 2, 'max_extension_days' => 7, 'is_active' => 1,
        ]);

        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-12-05', 'reason' => 'x'])->assertSessionHasErrors('new_due_date');
        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-11-26', 'reason' => 'x'])->assertSessionHasNoErrors();
    });

    it('menolak naskah yang sudah berstatus akhir atau di tahap lain', function () {
        $this->submission->update(['status' => SubmissionStatus::Published]);

        extend($this->submission, $this->se, ['target' => 'production', 'new_due_date' => '2026-12-01', 'reason' => 'x'])->assertForbidden();
    });
});

describe('otorisasi', function () {
    it('menolak author, reviewer, Copy Editor, Admin Jurnal, SE lain, dan pengguna jurnal lain', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InProduction, ['current_stage' => 'production', 'due_at' => now()->addDays(2)]);
        $payload    = ['target' => 'production', 'new_due_date' => '2026-12-01', 'reason' => 'x'];

        $outsiders = [
            $this->author,
            userWithRole(RoleSlug::Reviewer, $this->journal),
            userWithRole(RoleSlug::CopyEditor, $this->journal),
            userWithRole(RoleSlug::JournalAdmin, $this->journal),
            userWithRole(RoleSlug::SectionEditor, $this->journal),
            userWithRole(RoleSlug::Eic, Journal::factory()->create()),
        ];

        foreach ($outsiders as $user) {
            extend($submission, $user, $payload)->assertForbidden();
        }

        expect($submission->fresh()->due_at->toDateString())->toBe(now()->addDays(2)->toDateString());
        $this->assertDatabaseCount('deadline_extensions', 0);
    });

    it('menolak EIC yang menulis naskah itu sendiri', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InProduction, ['current_stage' => 'production', 'due_at' => now()->addDays(2), 'author_id' => $this->eic->id]);

        extend($submission, $this->eic, ['target' => 'production', 'new_due_date' => '2026-12-01', 'reason' => 'x'])->assertForbidden();
    });
});

describe('tampilan', function () {
    it('menampilkan tombol Perpanjang pada review yang diterima untuk Section Editor dan EIC', function () {
        $submission = extensionSubmission($this, SubmissionStatus::InReview);
        acceptedReviewFor($this, $submission);

        $this->actingAs($this->se)->get(route('journal.editorial.assigned.show', [$this->journal, $submission]))->assertOk()->assertSee('Perpanjang');
        $this->actingAs($this->eic)->get(route('journal.editorial.submissions.show', [$this->journal, $submission]))->assertOk()->assertSee('Perpanjang');
    });
});
