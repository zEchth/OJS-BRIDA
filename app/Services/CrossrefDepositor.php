<?php

namespace App\Services;

use App\Jobs\DepositArticleDoi;
use App\Models\ArticleMetadata;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pendaftaran DOI artikel terbit ke Crossref lewat antrean. Kegagalan hanya menyimpan galat pada metadata
 * artikel dan tidak pernah membatalkan penerbitan. Kredensial tidak ditulis ke log atau pesan galat.
 */
class CrossrefDepositor
{
    public function __construct(private readonly CrossrefXml $xml) {}

    /** Jurnal siap mendaftarkan DOI bila prefix, username, dan kata sandi Crossref terisi. */
    public function isConfigured(Journal $journal): bool
    {
        return filled($journal->doi_prefix) && filled($journal->crossref_username) && filled($journal->crossref_password);
    }

    /**
     * Menandai DOI artikel `pending` dan mengirim job setelah transaksi berhasil. Dilewati tanpa galat bila
     * jurnal belum dikonfigurasi, artikel tanpa DOI, atau DOI sudah terdaftar. Mengembalikan true bila dijadwalkan.
     */
    public function queue(Submission $submission): bool
    {
        $submission->loadMissing('journal');

        if (! $this->isConfigured($submission->journal)) {
            return false;
        }

        return DB::transaction(function () use ($submission): bool {
            $metadata = ArticleMetadata::where('submission_id', $submission->id)->lockForUpdate()->first();

            if ($metadata === null || blank($metadata->doi) || $metadata->doi_status === ArticleMetadata::DOI_REGISTERED) {
                return false;
            }

            $metadata->update(['doi_status' => ArticleMetadata::DOI_PENDING, 'doi_last_error' => null]);
            DepositArticleDoi::dispatch($metadata->id)->afterCommit();

            return true;
        });
    }

    /**
     * Mencoba ulang DOI yang gagal atas permintaan EIC.
     *
     * @throws ProductionBlockedException
     */
    public function retry(Submission $submission, User $user): void
    {
        $submission->loadMissing('journal');

        if (! $this->isConfigured($submission->journal)) {
            throw new ProductionBlockedException('Prefix atau kredensial Crossref jurnal belum lengkap. Admin Jurnal perlu melengkapinya di tab Crossref & DOI pada Atur Jurnal.');
        }

        DB::transaction(function () use ($submission, $user): void {
            $metadata = ArticleMetadata::where('submission_id', $submission->id)->lockForUpdate()->first();

            if ($metadata === null || $metadata->doi_status !== ArticleMetadata::DOI_FAILED || blank($metadata->doi)) {
                throw new ProductionBlockedException('Hanya DOI yang gagal didaftarkan yang dapat dicoba lagi.');
            }

            $metadata->update(['doi_status' => ArticleMetadata::DOI_PENDING, 'doi_last_error' => null]);
            $this->log($submission, 'doi_retry', $metadata->doi, $user);
            DepositArticleDoi::dispatch($metadata->id)->afterCommit();
        });
    }

    /**
     * Dijalankan job. Idempoten: hanya DOI berstatus `pending` yang dikirim, sehingga job ganda atau
     * job yang tertinggal tidak mendaftarkan ulang DOI yang sudah `registered`.
     */
    public function deposit(int $metadataId): void
    {
        $metadata = DB::transaction(function () use ($metadataId): ?ArticleMetadata {
            $locked = ArticleMetadata::whereKey($metadataId)->lockForUpdate()->first();

            return $locked !== null && $locked->doi_status === ArticleMetadata::DOI_PENDING && filled($locked->doi) ? $locked : null;
        });

        if ($metadata === null) {
            return;
        }

        $submission = Submission::with('journal')->find($metadata->submission_id);
        $issue      = $submission?->issueArticle?->issue;

        if ($submission === null || $issue === null) {
            $this->fail($metadata, $submission, 'Artikel tidak berada di edisi.');

            return;
        }

        $journal = $submission->journal;

        if (! $this->isConfigured($journal)) {
            $this->fail($metadata, $submission, 'Prefix atau kredensial Crossref jurnal belum lengkap.');

            return;
        }

        try {
            $xml      = $this->xml->build($submission, $metadata, $issue, $journal);
            $url      = config($journal->crossref_mode === 'production' ? 'services.crossref.production_url' : 'services.crossref.test_url');
            $response = Http::timeout((int) config('services.crossref.timeout', 30))
                ->attach('fname', $xml, "deposit-{$submission->id}.xml")
                ->post($url, [
                    'operation'    => 'doMDUpload',
                    'login_id'     => $journal->crossref_username,
                    'login_passwd' => $journal->crossref_password,
                ]);
        } catch (Throwable $e) {
            $this->fail($metadata, $submission, 'Tidak dapat menghubungi Crossref: '.$e::class);

            return;
        }

        if ($response->successful()) {
            $metadata->update(['doi_status' => ArticleMetadata::DOI_REGISTERED, 'doi_deposited_at' => now(), 'doi_last_error' => null]);
            $this->log($submission, 'doi_registered', $metadata->doi);

            return;
        }

        $this->fail($metadata, $submission, "Crossref menolak deposit (HTTP {$response->status()}).");
    }

    private function fail(ArticleMetadata $metadata, ?Submission $submission, string $message): void
    {
        $metadata->update(['doi_status' => ArticleMetadata::DOI_FAILED, 'doi_last_error' => $message]);

        if ($submission !== null) {
            $this->log($submission, 'doi_failed', $message);
        }
    }

    private function log(Submission $submission, string $action, ?string $description, ?User $user = null): void
    {
        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $user?->id,
            'action'        => $action,
            'description'   => $description,
        ]);
    }
}
