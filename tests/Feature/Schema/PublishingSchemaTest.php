<?php

use App\Models\ArticleMetadata;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\Submission;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('membuat galley, metadata, edisi, dan artikel edisi lewat factory dengan relasinya', function () {
    $submission = Submission::factory()->submitted()->create();
    $file       = ProductionFile::factory()->public()->create(['submission_id' => $submission->id]);
    $metadata   = ArticleMetadata::factory()->create(['submission_id' => $submission->id]);
    $issue      = Issue::factory()->create(['journal_id' => $submission->journal_id]);
    $placement  = IssueArticle::factory()->create(['issue_id' => $issue->id, 'submission_id' => $submission->id]);

    expect($file->submission->is($submission))->toBeTrue()
        ->and($file->uploader)->not->toBeNull()
        ->and($file->is_public)->toBeTrue()
        ->and($submission->productionFiles->pluck('id')->all())->toBe([$file->id])
        ->and($submission->metadata->is($metadata))->toBeTrue()
        ->and($submission->issueArticle->is($placement))->toBeTrue()
        ->and($placement->issue->is($issue))->toBeTrue()
        ->and($issue->articles->pluck('submission_id')->all())->toBe([$submission->id])
        ->and($issue->journal->issues->pluck('id')->all())->toContain($issue->id);
});

it('membuat artikel edisi dari jurnal yang sama dengan edisinya lewat factory', function () {
    $placement = IssueArticle::factory()->create();

    expect($placement->submission->journal_id)->toBe($placement->issue->journal_id);
});

it('mengurutkan artikel dalam edisi menurut urutan', function () {
    $issue  = Issue::factory()->create();
    $second = IssueArticle::factory()->create(['issue_id' => $issue->id, 'sequence' => 2]);
    $first  = IssueArticle::factory()->create(['issue_id' => $issue->id, 'sequence' => 1]);

    expect($issue->articles->pluck('id')->all())->toBe([$first->id, $second->id]);
});

it('menolak kombinasi volume, nomor, dan tahun yang sama dalam satu jurnal', function () {
    $issue = Issue::factory()->create(['volume' => '3', 'number' => '2', 'year' => 2026]);

    Issue::factory()->create(['journal_id' => $issue->journal_id, 'volume' => '3', 'number' => '2', 'year' => 2026]);
})->throws(QueryException::class);

it('mengizinkan kombinasi yang sama di jurnal lain', function () {
    Issue::factory()->create(['volume' => '3', 'number' => '2', 'year' => 2026]);
    Issue::factory()->create(['volume' => '3', 'number' => '2', 'year' => 2026]);

    expect(Issue::count())->toBe(2);
});

it('menolak satu artikel di dua edisi', function () {
    $placement = IssueArticle::factory()->create();

    IssueArticle::factory()->create(['issue_id' => Issue::factory()->create(['journal_id' => $placement->issue->journal_id])->id, 'submission_id' => $placement->submission_id]);
})->throws(QueryException::class);

it('menolak DOI ganda tetapi mengizinkan banyak artikel tanpa DOI', function () {
    ArticleMetadata::factory()->withDoi('10.12345/jti.2026.0001')->create();
    ArticleMetadata::factory()->create();
    ArticleMetadata::factory()->create();

    expect(ArticleMetadata::count())->toBe(3);

    ArticleMetadata::factory()->withDoi('10.12345/jti.2026.0001')->create();
})->throws(QueryException::class);

it('menyimpan status DOI dengan nilai awal none dan state factory', function () {
    expect(ArticleMetadata::factory()->create()->fresh()->doi_status)->toBe(ArticleMetadata::DOI_NONE);

    $registered = ArticleMetadata::factory()->registered()->create();
    expect($registered->doi_status)->toBe(ArticleMetadata::DOI_REGISTERED)
        ->and($registered->doi_deposited_at)->not->toBeNull()
        ->and($registered->isDoiLocked())->toBeTrue();

    $failed = ArticleMetadata::factory()->failed('10.12345/jti.2026.0002')->create();
    expect($failed->doi_last_error)->not->toBeNull()->and($failed->isDoiLocked())->toBeFalse();
});

it('memberi nilai awal pengaturan Crossref jurnal', function () {
    $journal = Journal::factory()->create()->fresh();

    expect($journal->crossref_mode)->toBe('test')
        ->and($journal->doi_sequence)->toBe(0)
        ->and($journal->crossref_username)->toBeNull()
        ->and($journal->crossref_password)->toBeNull();
});

it('menyimpan kata sandi Crossref terenkripsi dan menyembunyikan kredensial dari serialisasi', function () {
    $journal = Journal::factory()->withCrossref('production')->create();

    $raw = DB::table('journals')->where('id', $journal->id)->value('crossref_password');

    expect($raw)->not->toBe('rahasia-crossref')->and($raw)->not->toContain('rahasia')
        ->and($journal->fresh()->crossref_password)->toBe('rahasia-crossref')
        ->and($journal->fresh()->crossref_mode)->toBe('production')
        ->and($journal->toArray())->not->toHaveKeys(['crossref_password', 'crossref_username'])
        ->and($journal->toJson())->not->toContain('rahasia-crossref')->not->toContain('depositor');
});

it('menghapus galley dan metadata saat naskah dihapus tetapi menolak bila sudah masuk edisi', function () {
    $submission = Submission::factory()->submitted()->create();
    ProductionFile::factory()->create(['submission_id' => $submission->id]);
    ArticleMetadata::factory()->create(['submission_id' => $submission->id]);

    Submission::whereKey($submission->id)->delete();

    expect(ProductionFile::count())->toBe(0)->and(ArticleMetadata::count())->toBe(0);

    $placed = IssueArticle::factory()->create();
    expect(fn () => Submission::whereKey($placed->submission_id)->delete())->toThrow(QueryException::class);
});

it('menghapus artikel edisi saat edisi dihapus', function () {
    $placement = IssueArticle::factory()->create();

    Issue::whereKey($placement->issue_id)->delete();

    expect(IssueArticle::count())->toBe(0);
});
