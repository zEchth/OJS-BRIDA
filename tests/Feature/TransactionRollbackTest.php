<?php

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Exceptions;

/*
| NF-05: bila satu langkah gagal di tengah transaksi editorial, tidak ada perubahan yang tersimpan.
| Kegagalan dipicu saat notifikasi ditulis, yaitu sesudah naskah, log, dan data terkait sudah ditulis.
*/
beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->eic     = userWithRole(RoleSlug::Eic, $this->journal);
});

/** Menggagalkan penulisan notifikasi ke-$nth, meniru gangguan di tengah transaksi. */
function failOnNotification(int $nth = 1): void
{
    $written = 0;

    UserNotification::creating(function () use (&$written, $nth): void {
        if (++$written === $nth) {
            throw new RuntimeException('Gangguan buatan di tengah transaksi');
        }
    });
}

it('membatalkan pengiriman naskah seluruhnya bila gagal di tengah transaksi', function () {
    Exceptions::fake();
    $author = userWithRole(RoleSlug::Author, $this->journal);
    $draft  = Submission::factory()->create([
        'journal_id'             => $this->journal->id,
        'author_id'              => $author->id,
        'title'                  => 'Mikrohidro untuk Desa',
        'abstract'               => 'Abstrak lengkap.',
        'keywords'               => ['energi', 'desa', 'mikrohidro'],
        'requirements_agreed_at' => now(),
    ]);
    SubmissionFile::factory()->for($draft)->create(['uploaded_by' => $author->id]);
    $draft->ensureSubmitterContributor();
    failOnNotification();

    $response = $this->actingAs($author)->post(route('wizard.submit', $draft));

    $response->assertInternalServerError();
    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'Gangguan buatan di tengah transaksi');
    expect($draft->fresh())
        ->status->toBe(SubmissionStatus::Draft)
        ->submitted_at->toBeNull()
        ->current_stage->toBeNull();
    $this->assertDatabaseCount('submission_logs', 0);
    $this->assertDatabaseCount('user_notifications', 0);
});

it('membatalkan keputusan EIC seluruhnya bila gagal di tengah transaksi', function () {
    Exceptions::fake();
    $submission = Submission::factory()->submitted()->create([
        'journal_id'    => $this->journal->id,
        'status'        => SubmissionStatus::InReview,
        'current_stage' => 'review',
    ]);
    $round = ReviewRound::factory()->create(['submission_id' => $submission->id]);
    failOnNotification();

    $response = $this->actingAs($this->eic)->post(route('journal.editorial.submissions.decide', [$this->journal, $submission]), [
        'decision'                       => 'minor_revision',
        'comments_to_author'             => 'Mohon perbaiki bagian metode.',
        'confirm_without_recommendation' => '1',
    ]);

    $response->assertInternalServerError();
    Exceptions::assertReported(RuntimeException::class);
    expect($submission->fresh())
        ->status->toBe(SubmissionStatus::InReview)
        ->current_stage->toBe('review');
    expect($round->fresh())
        ->status->toBe('open')
        ->closed_at->toBeNull();
    $this->assertDatabaseCount('editorial_decisions', 0);
    $this->assertDatabaseCount('submission_revisions', 0);
    $this->assertDatabaseCount('submission_logs', 0);
});

it('membatalkan penerbitan semua artikel bila artikel kedua gagal diproses', function () {
    Exceptions::fake();
    $issue    = Issue::factory()->create(['journal_id' => $this->journal->id]);
    $articles = collect([1, 2])->map(function (int $sequence) use ($issue): Submission {
        $submission = Submission::factory()->submitted()->create(['journal_id' => $this->journal->id, 'status' => SubmissionStatus::InProduction]);
        ProductionFile::factory()->create(['submission_id' => $submission->id]);
        ProductionProof::factory()->approved()->create(['submission_id' => $submission->id]);
        ArticleMetadata::factory()->create(['submission_id' => $submission->id]);
        IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id, 'sequence' => $sequence]);

        return $submission;
    });
    failOnNotification(2);

    $response = $this->actingAs($this->eic)->post(route('journal.editorial.issues.publish', [$this->journal, $issue]));

    $response->assertInternalServerError();
    Exceptions::assertReported(RuntimeException::class);
    expect($issue->fresh()->status)->toBe(Issue::STATUS_DRAFT);
    expect($articles->map(fn (Submission $submission) => $submission->fresh()->status)->all())
        ->toBe([SubmissionStatus::InProduction, SubmissionStatus::InProduction]);
    expect(SubmissionLog::count())->toBe(0)
        ->and(UserNotification::count())->toBe(0);
});
