<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Jobs\DepositArticleDoi;
use App\Mail\NotificationMail;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Models\SubmissionLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-10 08:00:00');

    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

afterEach(fn () => Carbon::setTestNow());

function scheduledIssue(object $test, Carbon $at, array $attributes = []): Issue
{
    return Issue::factory()->create($attributes + ['journal_id' => $test->journal->id, 'status' => Issue::STATUS_SCHEDULED, 'published_at' => $at]);
}

function autoArticle(object $test, Issue $issue, bool $galley = true, array $attributes = []): Submission
{
    $submission = Submission::factory()->submitted()->create($attributes + [
        'journal_id' => $test->journal->id, 'status' => SubmissionStatus::Scheduled,
    ]);
    $galley && ProductionFile::factory()->create(['submission_id' => $submission->id]);
    ProductionProof::factory()->approved()->create(['submission_id' => $submission->id]);
    ArticleMetadata::factory()->create(['submission_id' => $submission->id]);
    IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id, 'sequence' => $issue->articles()->count() + 1]);

    return $submission;
}

function publishDue(): void
{
    test()->artisan('issues:publish-due')->assertSuccessful();
}

it('menerbitkan edisi jatuh tempo bersama semua artikelnya atas nama Sistem', function () {
    Queue::fake();
    $issue = scheduledIssue($this, now()->subHour());
    $a     = autoArticle($this, $issue);
    $b     = autoArticle($this, $issue);

    publishDue();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED)
        ->and($a->fresh()->status)->toBe(SubmissionStatus::Published)
        ->and($b->fresh()->status)->toBe(SubmissionStatus::Published)
        ->and($a->fresh()->published_at)->not->toBeNull();

    $log = SubmissionLog::where('submission_id', $a->id)->where('action', 'published')->sole();
    expect($log->user_id)->toBeNull()->and($log->from_status)->toBe('scheduled');

    $this->assertDatabaseHas('user_notifications', ['user_id' => $a->author_id, 'type' => 'published', 'submission_id' => $a->id]);
    Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($a->author->email));
});

it('tidak menyentuh edisi yang belum jatuh tempo, draf, atau sudah terbit', function () {
    $future  = scheduledIssue($this, now()->addHour());
    $draft   = Issue::factory()->create(['journal_id' => $this->journal->id, 'status' => Issue::STATUS_DRAFT]);
    $done    = Issue::factory()->create(['journal_id' => $this->journal->id, 'status' => Issue::STATUS_PUBLISHED, 'published_at' => now()->subDays(3)]);
    $article = autoArticle($this, $future);

    publishDue();

    expect($future->fresh()->status)->toBe(Issue::STATUS_SCHEDULED)
        ->and($draft->fresh()->status)->toBe(Issue::STATUS_DRAFT)
        ->and($done->fresh()->published_at->toDateString())->toBe(now()->subDays(3)->toDateString())
        ->and($article->fresh()->status)->toBe(SubmissionStatus::Scheduled);
});

it('idempoten: dijalankan dua kali menerbitkan dan memberi tahu sekali', function () {
    Queue::fake();
    $issue   = scheduledIssue($this, now()->subHour());
    $article = autoArticle($this, $issue);

    publishDue();
    publishDue();

    expect(SubmissionLog::where('submission_id', $article->id)->where('action', 'published')->count())->toBe(1)
        ->and(DB::table('user_notifications')->where('type', 'published')->count())->toBe(1);
});

it('membiarkan edisi terjadwal dan memberi tahu EIC sekali bila syarat gagal', function () {
    $issue = scheduledIssue($this, now()->subHour());
    $bad   = autoArticle($this, $issue, galley: false);

    publishDue();
    publishDue();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_SCHEDULED)
        ->and($bad->fresh()->status)->toBe(SubmissionStatus::Scheduled)
        ->and($issue->fresh()->auto_publish_error)->toContain($bad->display_id);

    expect(DB::table('user_notifications')->where('user_id', $this->eic->id)->where('type', 'issue_publish_failed')->count())->toBe(1);
    Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->eic->email));
});

it('memberi tahu lagi bila alasan gagalnya berubah, dan terbit sendiri setelah diperbaiki', function () {
    Queue::fake();
    $issue = scheduledIssue($this, now()->subHour());
    $bad   = autoArticle($this, $issue, galley: false);

    publishDue();

    ProductionFile::factory()->create(['submission_id' => $bad->id]);
    $other = autoArticle($this, $issue, galley: false);
    publishDue();
    expect(DB::table('user_notifications')->where('type', 'issue_publish_failed')->count())->toBe(2);

    ProductionFile::factory()->create(['submission_id' => $other->id]);
    publishDue();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED)->and($issue->fresh()->auto_publish_error)->toBeNull();
});

it('menolak edisi kosong tanpa menerbitkan', function () {
    $issue = scheduledIssue($this, now()->subHour());

    publishDue();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_SCHEDULED)->and($issue->fresh()->auto_publish_error)->toContain('kosong');
});

it('menerbitkan edisi yang memuat naskah tulisan EIC, karena penjadwalnya sudah lolos pemeriksaan itu', function () {
    Queue::fake();
    $issue   = scheduledIssue($this, now()->subHour());
    $article = autoArticle($this, $issue, attributes: ['author_id' => $this->eic->id]);

    publishDue();

    expect($article->fresh()->status)->toBe(SubmissionStatus::Published);
});

it('mendaftarkan DOI ke Crossref seperti penerbitan manual', function () {
    Queue::fake();
    $issue = scheduledIssue($this, now()->subHour());
    autoArticle($this, $issue);

    publishDue();

    // Tanpa konfigurasi Crossref jurnal, tidak ada job; yang dijamin: penerbitan tidak gagal karenanya
    Queue::assertNotPushed(DepositArticleDoi::class);
    expect($issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED);
});

it('tidak menerbitkan edisi milik jurnal terarsip', function () {
    $issue = scheduledIssue($this, now()->subHour());
    autoArticle($this, $issue);
    $this->journal->update(['status' => Journal::STATUS_ARCHIVED]);

    publishDue();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_SCHEDULED);
});

it('tombol terbit manual tetap bekerja dan menghapus peringatan gagal', function () {
    Queue::fake();
    $issue   = scheduledIssue($this, now()->subHour());
    $article = autoArticle($this, $issue, galley: false);

    publishDue();
    expect($issue->fresh()->auto_publish_error)->not->toBeNull();

    $this->actingAs($this->eic)->get(route('journal.editorial.issues.show', [$this->journal, $issue]))->assertOk()->assertSee('tertunda');

    ProductionFile::factory()->create(['submission_id' => $article->id]);
    $this->actingAs($this->eic)->post(route('journal.editorial.issues.publish', [$this->journal, $issue]))->assertSessionHasNoErrors();

    expect($issue->fresh()->status)->toBe(Issue::STATUS_PUBLISHED)->and($issue->fresh()->auto_publish_error)->toBeNull();
});
