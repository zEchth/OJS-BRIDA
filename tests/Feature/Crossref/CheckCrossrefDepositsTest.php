<?php

use App\Models\ArticleMetadata;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Services\CrossrefDepositor;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->journal = Journal::factory()->withCrossref()->create();
});

function awaitingDeposit(object $test, array $attributes = []): ArticleMetadata
{
    $submission = Submission::factory()->submitted()->create(['journal_id' => $test->journal->id]);

    return ArticleMetadata::factory()->withDoi('10.12345/jti.2026.0001', ArticleMetadata::DOI_PENDING)->create([
        'submission_id'    => $submission->id,
        'doi_batch_file'   => 'deposit-uji.xml',
        'doi_deposit_mode' => 'production',
        'doi_deposited_at' => now(),
        ...$attributes,
    ]);
}

function diagnostic(string $recordStatus, string $message = 'Successfully added', string $doi = '10.12345/jti.2026.0001', string $rootStatus = 'completed'): string
{
    return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <doi_batch_diagnostic status="{$rootStatus}" sp="cr5.crossref.org">
            <submission_id>1</submission_id>
            <batch_id>ojs-1</batch_id>
            <record_diagnostic status="{$recordStatus}">
                <doi>{$doi}</doi>
                <msg>{$message}</msg>
            </record_diagnostic>
        </doi_batch_diagnostic>
        XML;
}

it('menanyakan hasil ke server tujuan kiriman dan hanya mendaftarkan hasil produksi', function (string $mode, string $host, string $status) {
    // Mode jurnal sengaja berbeda: yang menentukan adalah server tujuan saat berkas dikirim
    $this->journal->update(['crossref_mode' => $mode === 'test' ? 'production' : 'test']);
    $metadata = awaitingDeposit($this, ['doi_deposit_mode' => $mode]);
    Http::fake(['*' => Http::response(diagnostic('Success'))]);

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), "https://{$host}/servlet/submissionDownload?")
        && $request['usr'] === 'depositor' && $request['pwd'] === 'rahasia-crossref'
        && $request['file_name'] === 'deposit-uji.xml' && $request['type'] === 'result');
    expect($metadata->fresh()->doi_status)->toBe($status)
        ->and($metadata->fresh()->isDoiLocked())->toBe($status === ArticleMetadata::DOI_REGISTERED)
        ->and(SubmissionLog::where('submission_id', $metadata->submission_id)->where('action', "doi_{$status}")->count())->toBe(1);
})->with([
    'mode uji'      => ['test', 'test.crossref.org', ArticleMetadata::DOI_TESTED],
    'mode produksi' => ['production', 'doi.crossref.org', ArticleMetadata::DOI_REGISTERED],
]);

it('menganggap peringatan sebagai terdaftar dan mencatat peringatannya', function () {
    $metadata = awaitingDeposit($this);
    Http::fake(['*' => Http::response(diagnostic('Warning', 'Added with conflict'))]);

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    expect($metadata->fresh()->doi_status)->toBe(ArticleMetadata::DOI_REGISTERED)
        ->and(SubmissionLog::where('submission_id', $metadata->submission_id)->value('description'))->toContain('Added with conflict');
});

it('menandai gagal beserta alasan Crossref dan tidak mengunci DOI', function (string $doi) {
    $metadata = awaitingDeposit($this);
    Http::fake(['*' => Http::response(diagnostic('Failure', 'ISSN tidak sah', $doi))]);

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    $metadata->refresh();
    expect($metadata->doi_status)->toBe(ArticleMetadata::DOI_FAILED)
        ->and($metadata->doi_last_error)->toContain('ISSN tidak sah')
        ->and($metadata->isDoiLocked())->toBeFalse()
        ->and(SubmissionLog::where('submission_id', $metadata->submission_id)->where('action', 'doi_failed')->exists())->toBeTrue();
})->with([
    'gagal untuk DOI ini'   => ['10.12345/jti.2026.0001'],
    'berkas gagal diproses' => [''],
]);

it('tetap menunggu selama hasilnya belum pasti', function (string $body, int $status) {
    $metadata = awaitingDeposit($this);
    Http::fake(['*' => Http::response($body, $status)]);

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    expect($metadata->fresh()->doi_status)->toBe(ArticleMetadata::DOI_PENDING);
})->with([
    'masih diantrekan' => [diagnostic('Success', rootStatus: 'queued'), 200],
    'hasil DOI lain'   => [diagnostic('Success', doi: '10.12345/lain'), 200],
    'bukan XML'        => ['<html>gangguan', 200],
    'balasan kosong'   => ['', 200],
    'galat server'     => [diagnostic('Success'), 500],
]);

it('tetap menunggu bila Crossref tidak bisa dihubungi', function () {
    $metadata = awaitingDeposit($this);
    Http::fake(['*' => Http::failedConnection()]);

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    expect($metadata->fresh()->doi_status)->toBe(ArticleMetadata::DOI_PENDING);
});

it('menandai gagal bila hasil tidak kunjung diterima sampai batas tunggu', function () {
    $metadata = awaitingDeposit($this, ['doi_deposited_at' => now()->subDays(CrossrefDepositor::RESULT_WAIT_DAYS)->subMinute()]);
    Http::fake(['*' => Http::response('', 200)]);

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    expect($metadata->fresh()->doi_status)->toBe(ArticleMetadata::DOI_FAILED)
        ->and($metadata->fresh()->doi_last_error)->not->toContain('rahasia-crossref');
});

it('hanya mengecek deposit yang sudah terkirim dan masih menunggu', function () {
    awaitingDeposit($this, ['doi_batch_file' => null]);
    ArticleMetadata::factory()->registered('10.12345/jti.2026.0002')->create(['doi_batch_file' => 'lama.xml']);
    Http::fake();

    $this->artisan('crossref:check-deposits')->assertSuccessful();

    Http::assertNothingSent();
});
