<?php

use App\Enums\SubmissionStatus;
use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use Illuminate\Support\Facades\Http;

function xmlArticle(bool $doi = true): Submission
{
    $journal    = Journal::factory()->create(['abbreviation' => 'JTI']);
    $issue      = Issue::factory()->create(['journal_id' => $journal->id]);
    $submission = Submission::factory()->submitted()->create(['journal_id' => $journal->id, 'status' => SubmissionStatus::InProduction, 'title' => 'Judul Uji']);
    SubmissionAuthor::factory()->create(['submission_id' => $submission->id, 'author_name' => 'Budi Santoso']);
    ArticleMetadata::factory()->create(['submission_id' => $submission->id, 'doi' => $doi ? '10.12345/jti.2026.0001' : null]);
    IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id]);

    return $submission;
}

it('mencetak XML deposit tanpa mengirim apa pun ke Crossref', function () {
    Http::fake();
    $submission = xmlArticle();

    $this->artisan('crossref:xml', ['submission' => $submission->id])
        ->expectsOutputToContain('<doi>10.12345/jti.2026.0001</doi>')
        ->assertSuccessful();

    Http::assertNothingSent();
    expect($submission->metadata()->first()->doi_status)->toBe(ArticleMetadata::DOI_NONE);
});

it('menyimpan XML ke berkas bila diminta', function () {
    $path = sys_get_temp_dir().'/crossref-'.uniqid().'.xml';

    $this->artisan('crossref:xml', ['submission' => xmlArticle()->id, '--output' => $path])->assertSuccessful();

    expect(file_get_contents($path))->toContain('<doi_batch')->toContain('Judul Uji');
    unlink($path);
});

it('menolak artikel tanpa DOI atau naskah yang tidak ada', function () {
    $this->artisan('crossref:xml', ['submission' => xmlArticle(doi: false)->id])->assertFailed();
    $this->artisan('crossref:xml', ['submission' => 999999])->assertFailed();
});

it('memberi tahu bila berkas skema tidak ditemukan', function () {
    $this->artisan('crossref:xml', ['submission' => xmlArticle()->id, '--xsd' => '/tidak/ada.xsd'])->assertFailed();
});
