<?php

use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;

function publishedArticle(Issue $issue, string $title, int $sequence = 1, array $pages = ['1', '10'], SubmissionStatus $status = SubmissionStatus::Published): Submission
{
    $submission = Submission::factory()->create([
        'journal_id'   => $issue->journal_id,
        'title'        => $title,
        'status'       => $status,
        'published_at' => now(),
    ]);
    SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => 'Penulis '.$title]);
    IssueArticle::factory()->create([
        'issue_id' => $issue->id, 'submission_id' => $submission->id,
        'sequence' => $sequence, 'page_start' => $pages[0], 'page_end' => $pages[1],
    ]);

    return $submission;
}

it('menampilkan artikel terbit di beranda jurnal', function () {
    $journal = Journal::factory()->create(['status' => 'active']);
    $issue   = Issue::factory()->published()->create(['journal_id' => $journal->id]);
    publishedArticle($issue, 'Artikel Terbit Satu');

    $this->get(route('journal.home', $journal))
        ->assertOk()
        ->assertSee('Artikel Terbit Satu')
        ->assertSee($issue->label());
});

it('menyembunyikan artikel draf, terjadwal, ditarik, dan edisi belum terbit', function () {
    $journal        = Journal::factory()->create(['status' => 'active']);
    $published      = Issue::factory()->published()->create(['journal_id' => $journal->id]);
    $draftIssue     = Issue::factory()->draft()->create(['journal_id' => $journal->id]);
    $scheduledIssue = Issue::factory()->scheduled()->create(['journal_id' => $journal->id]);

    publishedArticle($published, 'Artikel Ditarik', 1, ['1', '2'], SubmissionStatus::Withdrawn);
    publishedArticle($draftIssue, 'Artikel Edisi Draf');
    publishedArticle($scheduledIssue, 'Artikel Edisi Terjadwal', 1, ['1', '2'], SubmissionStatus::Scheduled);

    foreach ([route('journal.home', $journal), route('home'), route('journal.issue', [$journal, $published])] as $url) {
        $this->get($url)->assertOk()
            ->assertDontSee('Artikel Ditarik')
            ->assertDontSee('Artikel Edisi Draf')
            ->assertDontSee('Artikel Edisi Terjadwal');
    }

    $this->get(route('journal.archive', $journal))
        ->assertOk()
        ->assertSee($published->label())
        ->assertDontSee($draftIssue->label())
        ->assertDontSee($scheduledIssue->label());
});

it('mengembalikan 404 untuk edisi yang belum terbit', function () {
    $journal = Journal::factory()->create(['status' => 'active']);

    foreach ([Issue::factory()->draft(), Issue::factory()->scheduled(), Issue::factory()->archived()] as $factory) {
        $issue = $factory->create(['journal_id' => $journal->id]);
        $this->get(route('journal.issue', [$journal, $issue]))->assertNotFound();
    }
});

it('mengembalikan 404 untuk edisi milik jurnal lain', function () {
    $journal = Journal::factory()->create(['status' => 'active']);
    $other   = Journal::factory()->create(['status' => 'active']);
    $issue   = Issue::factory()->published()->create(['journal_id' => $other->id]);

    $this->get(route('journal.issue', [$journal, $issue]))->assertNotFound();
});

it('menutup arsip dan edisi jurnal yang diarsipkan dan tidak menampilkannya di beranda portal', function () {
    $journal = Journal::factory()->create(['status' => 'archived']);
    $issue   = Issue::factory()->published()->create(['journal_id' => $journal->id]);
    publishedArticle($issue, 'Artikel Jurnal Arsip');

    $this->get(route('journal.archive', $journal))->assertNotFound();
    $this->get(route('journal.issue', [$journal, $issue]))->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee('Artikel Jurnal Arsip');
});

it('tidak mencampur artikel jurnal lain di beranda dan edisi', function () {
    $journal    = Journal::factory()->create(['status' => 'active']);
    $other      = Journal::factory()->create(['status' => 'active']);
    $otherIssue = Issue::factory()->published()->create(['journal_id' => $other->id]);
    publishedArticle($otherIssue, 'Artikel Jurnal Lain');

    $this->get(route('journal.home', $journal))->assertOk()->assertDontSee('Artikel Jurnal Lain');
    $this->get(route('journal.archive', $journal))->assertOk()->assertDontSee($otherIssue->label());
});

it('menampilkan artikel edisi sesuai urutan dan halaman', function () {
    $journal = Journal::factory()->create(['status' => 'active']);
    $issue   = Issue::factory()->published()->create(['journal_id' => $journal->id]);
    publishedArticle($issue, 'Artikel Kedua', 2, ['11', '20']);
    publishedArticle($issue, 'Artikel Pertama', 1, ['1', '10']);

    $this->get(route('journal.issue', [$journal, $issue]))
        ->assertOk()
        ->assertSeeInOrder(['Artikel Pertama', '1–10', 'Artikel Kedua', '11–20']);
});

it('menampilkan arsip terbaru lebih dulu dengan jumlah artikel', function () {
    $journal = Journal::factory()->create(['status' => 'active']);
    $old     = Issue::factory()->published()->create(['journal_id' => $journal->id, 'volume' => '1', 'number' => '1', 'year' => 2024]);
    $new     = Issue::factory()->published()->create(['journal_id' => $journal->id, 'volume' => '2', 'number' => '1', 'year' => 2026]);
    publishedArticle($new, 'A');
    publishedArticle($new, 'B', 2);

    $this->get(route('journal.archive', $journal))
        ->assertOk()
        ->assertSeeInOrder([$new->label(), '2 artikel', $old->label(), '0 artikel']);
});

it('menampilkan pesan kosong bila belum ada edisi terbit', function () {
    $journal = Journal::factory()->create(['status' => 'active']);

    $this->get(route('journal.home', $journal))->assertOk()->assertSee('Belum ada artikel yang diterbitkan');
    $this->get(route('journal.archive', $journal))->assertOk()->assertSee('Belum ada edisi yang diterbitkan');
});

it('menampilkan hanya artikel edisi terbaru di tab Rilisan Terbaru beranda jurnal', function () {
    $journal = Journal::factory()->create(['status' => 'active']);
    $old     = Issue::factory()->published()->create(['journal_id' => $journal->id, 'volume' => '1', 'number' => '1', 'year' => 2024]);
    $new     = Issue::factory()->published()->create(['journal_id' => $journal->id, 'volume' => '2', 'number' => '1', 'year' => 2026]);
    publishedArticle($old, 'Artikel Edisi Lama');
    publishedArticle($new, 'Artikel Edisi Baru');

    $this->get(route('journal.home', $journal))
        ->assertOk()
        ->assertSee('Current Issue:')
        ->assertSee('Artikel Edisi Baru')
        ->assertDontSee('Artikel Edisi Lama')
        ->assertSee('Lihat Semua Rilisan');
});
