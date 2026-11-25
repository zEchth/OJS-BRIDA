<?php

use App\Enums\DeadlineStage;
use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Mail\NotificationMail;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use App\Models\User;
use App\Services\RoleAssignmentService;
use App\Services\SubmissionNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-10 08:00:00');

    $this->journal = Journal::factory()->create();
    $this->se      = userWithRole(RoleSlug::SectionEditor, $this->journal);
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

afterEach(fn () => Carbon::setTestNow());

function reminderSubmission(object $test, SubmissionStatus $status, array $attributes = []): Submission
{
    return Submission::factory()->submitted()->create([
        'journal_id'        => $test->journal->id,
        'status'            => $status,
        'section_editor_id' => $test->se->id,
        'current_stage'     => null,
        'due_at'            => null,
        ...$attributes,
    ]);
}

function reminderStageConfig(Journal $journal, string $stage, array $attributes = []): void
{
    DB::table('journal_stage_deadlines')->updateOrInsert(
        ['journal_id' => $journal->id, 'stage' => $stage],
        ['duration_days' => 7, 'reminder_days_before' => 3, 'overdue_reminder_every_days' => 2, 'is_active' => 1, ...$attributes],
    );
}

function runReminders(): void
{
    test()->artisan('reminders:send-deadline')->assertSuccessful();
}

function reminderCount(User $user): int
{
    return DB::table('user_notifications')->where('user_id', $user->id)->where('type', 'deadline_reminder')->count();
}

function acceptedReview(Submission $submission, User $reviewer, Carbon $deadline): Review
{
    $round = ReviewRound::factory()->create(['submission_id' => $submission->id]);

    return Review::factory()->accepted()->create([
        'review_round_id' => $round->id, 'reviewer_id' => $reviewer->id, 'deadline' => $deadline,
    ]);
}

describe('pengingat sebelum tenggat', function () {
    it('mengirim ke reviewer saat tenggat masuk jendela pengingat, sekali saja', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDays(2));

        runReminders();
        runReminders();

        expect(reminderCount($reviewer))->toBe(1)
            ->and(reminderCount($this->se))->toBe(0);
        $this->assertDatabaseHas('reminder_logs', ['user_id' => $reviewer->id, 'stage' => 'review', 'reminder_type' => 'before_due']);
        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($reviewer->email));
    });

    it('tidak mengirim sebelum jendela pengingat dimulai', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDays(10));

        runReminders();

        expect(reminderCount($reviewer))->toBe(0);
    });

    it('menghormati reminder_days_before per jurnal dan nilai 0 mematikannya', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDays(2));
        reminderStageConfig($this->journal, 'review', ['reminder_days_before' => 0]);

        runReminders();
        expect(reminderCount($reviewer))->toBe(0);

        reminderStageConfig($this->journal, 'review', ['reminder_days_before' => 5]);
        runReminders();
        expect(reminderCount($reviewer))->toBe(1);
    });

    it('mengingatkan reviewer yang belum menjawab undangan menjelang batas jawab', function () {
        $reviewer = userWithRole(RoleSlug::Reviewer, $this->journal);
        $round    = ReviewRound::factory()->create(['submission_id' => reminderSubmission($this, SubmissionStatus::InReview)->id]);
        Review::factory()->create(['review_round_id' => $round->id, 'reviewer_id' => $reviewer->id, 'response_due_at' => now()->addDay()]);

        runReminders();

        $this->assertDatabaseHas('reminder_logs', ['user_id' => $reviewer->id, 'stage' => 'reviewer_response', 'reminder_type' => 'before_due']);
    });
});

describe('pengingat terlambat', function () {
    it('mengirim ke reviewer dan memberi tahu Section Editor, lalu mengulang sesuai interval', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->subDay());

        runReminders();
        expect(reminderCount($reviewer))->toBe(1)->and(reminderCount($this->se))->toBe(1);

        Carbon::setTestNow(now()->addDay());
        runReminders();
        expect(reminderCount($reviewer))->toBe(1);

        Carbon::setTestNow(now()->addDay());
        runReminders();
        expect(reminderCount($reviewer))->toBe(2)->and(reminderCount($this->se))->toBe(2);
    });

    it('tidak mengulang bila overdue_reminder_every_days = 0', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->subDay());
        reminderStageConfig($this->journal, 'review', ['overdue_reminder_every_days' => 0]);

        runReminders();
        Carbon::setTestNow(now()->addDays(30));
        runReminders();

        expect(reminderCount($reviewer))->toBe(1);
    });

    it('menghitung ulang dari tenggat baru setelah diperpanjang', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        $review     = acceptedReview($submission, $reviewer, now()->subDay());

        runReminders();
        $review->update(['deadline' => now()->addDays(2)]);
        runReminders();

        expect(reminderCount($reviewer))->toBe(2);
        $this->assertDatabaseHas('reminder_logs', ['user_id' => $reviewer->id, 'reminder_type' => 'before_due']);
    });

    it('memberi tahu EIC saat tahap milik Section Editor terlambat', function () {
        reminderSubmission($this, SubmissionStatus::InProduction, [
            'current_stage' => 'production', 'due_at' => now()->subDay(),
        ]);

        runReminders();

        expect(reminderCount($this->se))->toBe(1)->and(reminderCount($this->eic))->toBe(1);
    });

    it('tidak memuat identitas author pada pesan untuk reviewer', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $author     = User::factory()->create(['name' => 'Penulis Rahasia']);
        $submission = reminderSubmission($this, SubmissionStatus::InReview, ['author_id' => $author->id]);
        acceptedReview($submission, $reviewer, now()->subDay());

        runReminders();

        $message = DB::table('user_notifications')->where('user_id', $reviewer->id)->value('message');
        expect($message)->not->toContain('Penulis Rahasia');
    });
});

describe('penerima menurut tahap', function () {
    it('mengingatkan author untuk tenggat revisi dan tidak melibatkan EIC saat belum terlambat', function () {
        $author     = User::factory()->create();
        $submission = reminderSubmission($this, SubmissionStatus::RevisionRequired, ['author_id' => $author->id]);
        SubmissionRevision::factory()->create(['submission_id' => $submission->id, 'due_date' => now()->addDays(2)]);

        runReminders();

        expect(reminderCount($author))->toBe(1)->and(reminderCount($this->se))->toBe(0)->and(reminderCount($this->eic))->toBe(0);
    });

    it('mengingatkan Copy Editor saat menyusun hasil sunting', function () {
        $copyeditor = userWithRole(RoleSlug::CopyEditor, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InCopyediting);
        Copyediting::factory()->create([
            'submission_id' => $submission->id, 'copyeditor_id' => $copyeditor->id, 'due_date' => now()->addDay(),
        ]);

        runReminders();

        expect(reminderCount($copyeditor))->toBe(1);
    });

    it('mengirim pengingat screening ke EIC aktif kecuali yang penulisnya', function () {
        $authorEic = userWithRole(RoleSlug::Eic, $this->journal);
        reminderSubmission($this, SubmissionStatus::Submitted, [
            'current_stage' => 'screening', 'due_at' => now()->addDay(), 'author_id' => $authorEic->id, 'section_editor_id' => null,
        ]);

        runReminders();

        expect(reminderCount($this->eic))->toBe(1)->and(reminderCount($authorEic))->toBe(0);
    });

    it('mengirim pengingat evaluasi ke Section Editor naskah', function () {
        reminderSubmission($this, SubmissionStatus::InReview, [
            'current_stage' => 'editor_evaluation', 'due_at' => now()->addDay(),
        ]);

        runReminders();

        expect(reminderCount($this->se))->toBe(1);
    });
});

describe('pengecualian', function () {
    it('tidak mengirim untuk naskah berstatus akhir', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::Withdrawn, ['current_stage' => null]);
        acceptedReview($submission, $reviewer, now()->subDay());

        runReminders();

        expect(reminderCount($reviewer))->toBe(0)->and(reminderCount($this->se))->toBe(0);
    });

    it('tidak mengirim untuk review yang sudah dibatalkan atau selesai', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        $round      = ReviewRound::factory()->create(['submission_id' => $submission->id]);
        Review::factory()->cancelled()->create(['review_round_id' => $round->id, 'reviewer_id' => $reviewer->id, 'response_due_at' => now()->subDay()]);

        runReminders();

        expect(reminderCount($reviewer))->toBe(0);
    });

    it('tidak mengirim ke akun nonaktif', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal, 'active', User::factory()->create(['is_active' => false]));
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDay());

        runReminders();

        expect(reminderCount($reviewer))->toBe(0);
        Mail::assertNothingQueued();
    });

    it('tidak mengirim untuk jurnal terarsip', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDay());
        $this->journal->update(['status' => Journal::STATUS_ARCHIVED]);

        runReminders();

        expect(reminderCount($reviewer))->toBe(0);
    });

    it('tidak mengirim bila jurnal menonaktifkan pemantauan tahap itu', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDay());
        reminderStageConfig($this->journal, 'review', ['is_active' => 0]);

        runReminders();

        expect(reminderCount($reviewer))->toBe(0);
    });

    it('tidak mengirim untuk tahap yang tidak punya tenggat', function () {
        reminderSubmission($this, SubmissionStatus::InReview, ['current_stage' => 'editor_evaluation', 'due_at' => null]);

        runReminders();

        expect(reminderCount($this->se))->toBe(0);
    });
});

describe('email dan tautan', function () {
    it('mengantrekan email pengingat dengan tautan ke halaman yang sesuai peran', function () {
        $submission = reminderSubmission($this, SubmissionStatus::InReview, [
            'current_stage' => 'editor_evaluation', 'due_at' => now()->addDay(),
        ]);

        runReminders();

        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->se->email)
            && str_contains($mail->render(), route('journal.editorial.assigned.show', [$this->journal, $submission])));
    });
});

describe('pengaturan pengingat oleh Admin Jurnal', function () {
    function deadlinePayload(array $overrides = []): array
    {
        $payload = [];

        foreach (DeadlineStage::cases() as $stage) {
            $payload[$stage->value] = ['duration_days' => 10, 'reminder_days_before' => 2, 'overdue_reminder_every_days' => 1, 'is_active' => 1];
        }

        return ['deadlines' => [...$payload, ...$overrides]];
    }

    it('menyimpan hari pengingat per tahap dan pengingat mengikutinya', function () {
        $admin = userWithRole(RoleSlug::JournalAdmin, $this->journal);

        $this->actingAs($admin)
            ->put(route('journal.manage.deadlines.update', $this->journal), deadlinePayload([
                'review' => ['duration_days' => 10, 'reminder_days_before' => 6, 'overdue_reminder_every_days' => 1, 'is_active' => 1],
            ]))
            ->assertSessionHasNoErrors();

        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->addDays(5));

        runReminders();

        expect(reminderCount($reviewer))->toBe(1);
    });

    it('menolak pengaturan oleh Section Editor, author, dan Admin Jurnal jurnal lain', function () {
        $otherAdmin = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());

        foreach ([$this->se, User::factory()->create(), $otherAdmin] as $user) {
            $this->actingAs($user)
                ->put(route('journal.manage.deadlines.update', $this->journal), deadlinePayload())
                ->assertForbidden();
        }
    });
});

describe('Section Editor yang perannya dicabut (temuan audit F07)', function () {
    it('tidak lagi menerima pengingat; EIC aktif yang menerimanya', function (string $revocation) {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        acceptedReview($submission, $reviewer, now()->subDay());

        $assignment = $this->se->journalRoles()->where('journal_id', $this->journal->id)->firstOrFail();
        $admin      = userWithRole(RoleSlug::SystemAdmin);
        $revocation === 'nonaktif'
            ? app(RoleAssignmentService::class)->setActive($assignment, false, $admin)
            : app(RoleAssignmentService::class)->remove($assignment, $admin);

        runReminders();

        expect($submission->fresh()->section_editor_id)->toBe($this->se->id)
            ->and(reminderCount($this->se))->toBe(0)
            ->and(reminderCount($this->eic))->toBe(1)
            ->and(reminderCount($reviewer))->toBe(1);
        Mail::assertNotQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->se->email));
    })->with(['nonaktif', 'dihapus']);

    it('notifikasi editor (mis. review diterima) jatuh ke EIC aktif, bukan ke Section Editor yang dicabut', function () {
        $reviewer   = userWithRole(RoleSlug::Reviewer, $this->journal);
        $submission = reminderSubmission($this, SubmissionStatus::InReview);
        $assignment = $this->se->journalRoles()->where('journal_id', $this->journal->id)->firstOrFail();
        app(RoleAssignmentService::class)->setActive($assignment, false, userWithRole(RoleSlug::SystemAdmin));

        app(SubmissionNotifier::class)->reviewAccepted($submission->fresh(), $reviewer);

        expect(DB::table('user_notifications')->where('user_id', $this->se->id)->where('type', 'review_accepted')->count())->toBe(0)
            ->and(DB::table('user_notifications')->where('user_id', $this->eic->id)->where('type', 'review_accepted')->count())->toBe(1);
    });
});
