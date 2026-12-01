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
use Illuminate\Support\Str;
use Throwable;

/**
 * Pendaftaran DOI artikel terbit ke Crossref lewat antrean. Crossref hanya mengantrekan berkas yang diterima,
 * jadi DOI tetap `pending` sampai hasil prosesnya diambil (`checkPending`). Kegagalan hanya menyimpan galat pada
 * metadata artikel dan tidak pernah membatalkan penerbitan. Kredensial tidak ditulis ke log atau pesan galat.
 */
class CrossrefDepositor
{
    /** Lama menunggu hasil proses Crossref sebelum deposit dianggap gagal dan boleh dicoba lagi. */
    public const RESULT_WAIT_DAYS = 3;

    public function __construct(
        private readonly CrossrefXml $xml,
        private readonly CrossrefDiagnostic $diagnostic,
        private readonly DoiGenerator $dois,
    ) {}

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

            $this->markQueued($metadata);
            DepositArticleDoi::dispatch($metadata->id)->afterCommit();

            return true;
        });
    }

    /**
     * Mendaftarkan atau mengirim ulang DOI artikel terbit atas permintaan EIC: yang gagal, belum pernah dikirim,
     * atau baru lolos uji. `$doi` mengganti DOI artikel; bila kosong, DOI yang ada dipakai atau dibuat otomatis.
     *
     * @throws ProductionBlockedException
     * @throws DoiGenerationException
     */
    public function register(Submission $submission, User $user, ?string $doi = null): void
    {
        $submission->loadMissing('journal');

        if (! $this->isConfigured($submission->journal)) {
            throw new ProductionBlockedException('Prefix atau kredensial Crossref jurnal belum lengkap. Admin Jurnal perlu melengkapinya di menu Profil Jurnal, tab Crossref & DOI.');
        }

        DB::transaction(function () use ($submission, $user, $doi): void {
            // Sebelum metadata dikunci: pembuat DOI mengunci baris jurnal lebih dulu. DOI yang ada tidak ditimpa.
            if (blank($doi)) {
                $this->dois->ensure($submission);
            }

            $metadata = ArticleMetadata::where('submission_id', $submission->id)->lockForUpdate()->first()
                ?? ArticleMetadata::create(['submission_id' => $submission->id])->refresh();

            if (! $metadata->canRequestDoi()) {
                throw new ProductionBlockedException('DOI artikel ini sedang diproses atau sudah terdaftar.');
            }

            $action = $metadata->doi_status === ArticleMetadata::DOI_FAILED ? 'doi_retry' : 'doi_requested';

            if (filled($doi)) {
                $metadata->update(['doi' => trim($doi)]);
            }

            $this->markQueued($metadata);
            $this->log($submission, $action, $metadata->doi, $user);
            DepositArticleDoi::dispatch($metadata->id)->afterCommit();
        });
    }

    /**
     * Dijalankan job. Idempoten: hanya DOI berstatus `pending` yang belum terkirim yang dikirim, sehingga job
     * ganda atau job yang tertinggal tidak mengirim ulang berkas atau mendaftarkan ulang DOI yang sudah `registered`.
     */
    public function deposit(int $metadataId): void
    {
        $metadata = DB::transaction(function () use ($metadataId): ?ArticleMetadata {
            $locked = ArticleMetadata::whereKey($metadataId)->lockForUpdate()->first();

            return $locked !== null && $locked->doi_status === ArticleMetadata::DOI_PENDING && blank($locked->doi_batch_file) && filled($locked->doi) ? $locked : null;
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

        if (! $this->xml->hasIssn($journal)) {
            $this->fail($metadata, $submission, 'Jurnal belum memiliki ISSN yang diterima Crossref (8 karakter). Admin Jurnal perlu mengisinya di menu Profil Jurnal, lalu EIC mencoba lagi.');

            return;
        }

        $mode = $this->mode($journal->crossref_mode);

        // Nama berkas unik per pengiriman: dipakai untuk menanyakan hasil prosesnya ke Crossref
        $fileName = "deposit-{$submission->id}-".Str::uuid().'.xml';

        try {
            $xml      = $this->xml->build($submission, $metadata, $issue, $journal);
            $response = Http::timeout((int) config('services.crossref.timeout', 30))
                ->attach('fname', $xml, $fileName)
                ->post((string) config("services.crossref.{$mode}_url"), [
                    'operation'    => 'doMDUpload',
                    'login_id'     => $journal->crossref_username,
                    'login_passwd' => $journal->crossref_password,
                ]);
        } catch (Throwable $e) {
            $this->fail($metadata, $submission, 'Tidak dapat menghubungi Crossref: '.$e::class);

            return;
        }

        if ($response->successful()) {
            $metadata->update(['doi_batch_file' => $fileName, 'doi_deposit_mode' => $mode, 'doi_deposited_at' => now()]);

            return;
        }

        $this->fail($metadata, $submission, "Crossref menolak deposit (HTTP {$response->status()}).");
    }

    /**
     * Mengambil hasil proses semua deposit yang sudah diterima Crossref tetapi belum ada keputusannya.
     *
     * @return array{registered: int, tested: int, failed: int, pending: int}
     */
    public function checkPending(): array
    {
        $totals = [ArticleMetadata::DOI_REGISTERED => 0, ArticleMetadata::DOI_TESTED => 0, ArticleMetadata::DOI_FAILED => 0, ArticleMetadata::DOI_PENDING => 0];

        ArticleMetadata::query()
            ->with('submission.journal')
            ->where('doi_status', ArticleMetadata::DOI_PENDING)
            ->whereNotNull('doi_batch_file')
            ->lazyById()
            ->each(function (ArticleMetadata $metadata) use (&$totals): void {
                $totals[$this->checkResult($metadata)]++;
            });

        return $totals;
    }

    /**
     * Menerapkan hasil proses satu deposit. Selama belum ada keputusan, DOI tetap `pending` sampai batas tunggu
     * lewat, lalu ditandai gagal agar EIC bisa mencoba lagi. Mengembalikan status DOI sesudahnya.
     */
    private function checkResult(ArticleMetadata $metadata): string
    {
        $result = $this->fetchResult($metadata);

        if ($result === null && $metadata->doi_deposited_at?->gt(now()->subDays(self::RESULT_WAIT_DAYS))) {
            return ArticleMetadata::DOI_PENDING;
        }

        return DB::transaction(function () use ($metadata, $result): string {
            $locked = ArticleMetadata::whereKey($metadata->id)->lockForUpdate()->first();

            // Sudah diputuskan atau dikirim ulang oleh proses lain selagi Crossref ditanya
            if ($locked === null || $locked->doi_status !== ArticleMetadata::DOI_PENDING || $locked->doi_batch_file !== $metadata->doi_batch_file) {
                return $locked?->doi_status ?? ArticleMetadata::DOI_PENDING;
            }

            if ($result !== null && $result['registered']) {
                // Server uji tidak mendaftarkan DOI sungguhan
                $status = $locked->doi_deposit_mode === 'production' ? ArticleMetadata::DOI_REGISTERED : ArticleMetadata::DOI_TESTED;

                $locked->update(['doi_status' => $status, 'doi_last_error' => null]);
                $this->log($metadata->submission, "doi_{$status}", trim($locked->doi.' '.$result['message']));

                return $status;
            }

            $this->fail($locked, $metadata->submission, $result !== null
                ? "Crossref menolak deposit: {$result['message']}"
                : 'Hasil deposit tidak diterima dari Crossref setelah '.self::RESULT_WAIT_DAYS.' hari. Periksa email kontak jurnal dan kredensial Crossref, lalu coba lagi.');

            return ArticleMetadata::DOI_FAILED;
        });
    }

    /**
     * @return array{registered: bool, message: string}|null null bila hasilnya belum bisa dipastikan
     */
    private function fetchResult(ArticleMetadata $metadata): ?array
    {
        $journal = $metadata->submission->journal;

        if (! $this->isConfigured($journal)) {
            return null;
        }

        try {
            $response = Http::timeout((int) config('services.crossref.timeout', 30))
                ->get((string) config("services.crossref.{$this->mode($metadata->doi_deposit_mode)}_result_url"), [
                    'usr'       => $journal->crossref_username,
                    'pwd'       => $journal->crossref_password,
                    'file_name' => $metadata->doi_batch_file,
                    'type'      => 'result',
                ]);
        } catch (Throwable) {
            // Tidak dilaporkan: pesannya memuat alamat berisi kata sandi, dan pengecekan berikutnya mengulang
            return null;
        }

        return $response->successful() ? $this->diagnostic->read($response->body(), (string) $metadata->doi) : null;
    }

    /** Selain `production` selalu dianggap mode uji. */
    private function mode(?string $mode): string
    {
        return $mode === 'production' ? 'production' : 'test';
    }

    private function markQueued(ArticleMetadata $metadata): void
    {
        $metadata->update([
            'doi_status'       => ArticleMetadata::DOI_PENDING,
            'doi_batch_file'   => null,
            'doi_deposit_mode' => null,
            'doi_deposited_at' => null,
            'doi_last_error'   => null,
        ]);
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
