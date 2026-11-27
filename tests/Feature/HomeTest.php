<?php

use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;

function homeArticle(Issue $issue, string $title, ?string $publishedAt = null): Submission
{
    $submission = Submission::factory()->create([
        'journal_id'   => $issue->journal_id,
        'title'        => $title,
        'status'       => SubmissionStatus::Published,
        'published_at' => $publishedAt ?? now(),
    ]);
    SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => 'Penulis '.$title]);
    IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id]);

    return $submission;
}

it('menampilkan beranda publik dengan judul Sistem Informasi', function () {
    $this->get('/')->assertOk()
        ->assertSee('Sistem Informasi Publikasi Ilmiah Daerah')
        ->assertDontSee('Pusat Informasi Publikasi Ilmiah Daerah');
});

it('mengelompokkan artikel terbaru per jurnal, paling banyak tiga per jurnal', function () {
    $older = Journal::factory()->create(['status' => 'active', 'name' => 'Jurnal Lama']);
    $newer = Journal::factory()->create(['status' => 'active', 'name' => 'Jurnal Baru']);
    $empty = Journal::factory()->create(['status' => 'active', 'name' => 'Jurnal Kosong']);

    $olderIssue = Issue::factory()->published()->create(['journal_id' => $older->id]);
    $newerIssue = Issue::factory()->published()->create(['journal_id' => $newer->id]);

    foreach (range(1, 4) as $n) {
        homeArticle($olderIssue, "Artikel Lama {$n}", now()->subDays(10 - $n)->toDateTimeString());
    }
    homeArticle($newerIssue, 'Artikel Baru 1', now()->toDateTimeString());

    $groups = $this->get('/')->assertOk()->viewData('articleGroups');

    expect($groups->pluck('journal.id')->all())->toBe([$newer->id, $older->id])
        ->and($groups[1]['articles']->pluck('title')->all())->toBe(['Artikel Lama 4', 'Artikel Lama 3', 'Artikel Lama 2'])
        ->and($groups->pluck('journal.id'))->not->toContain($empty->id);
});

it('menampilkan jurnal unggulan lebih dulu di direktori jurnal', function () {
    Journal::factory()->create(['status' => 'active', 'name' => 'A Jurnal Biasa']);
    $featured = Journal::factory()->create(['status' => 'active', 'name' => 'Z Jurnal Unggulan', 'is_featured' => true]);

    expect($this->get('/')->viewData('journals')->first()->id)->toBe($featured->id);
});

it('memberi tombol Terbitan terbaru hanya pada jurnal yang punya edisi terbit', function () {
    $published   = Journal::factory()->create(['status' => 'active']);
    $unpublished = Journal::factory()->create(['status' => 'active']);

    Issue::factory()->published()->create(['journal_id' => $published->id, 'year' => 2025]);
    $latest = Issue::factory()->published()->create(['journal_id' => $published->id, 'year' => 2026]);
    $draft  = Issue::factory()->create(['journal_id' => $unpublished->id]);

    $this->get('/')->assertOk()
        ->assertSee(route('journal.home', ['journal' => $published]))
        ->assertSee(route('journal.home', ['journal' => $unpublished]))
        ->assertSee(route('journal.issue', ['journal' => $published, 'issue' => $latest->id]))
        ->assertDontSee(route('journal.issue', ['journal' => $unpublished, 'issue' => $draft->id]));
});
