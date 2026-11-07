<?php

namespace App\Services;

use App\Models\ArticleMetadata;
use App\Models\Journal;
use App\Models\Submission;
use App\Support\Wita;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembuat DOI otomatis: `{prefix}/{singkatan}.{tahun}.{nomor urut per jurnal}`, mis. `10.12345/jti.2026.0042`.
 * Sufiks bersifat opaque dan stabil (tidak memakai ID naskah internal). Nomor urut diambil dari penghitung
 * `journals.doi_sequence` di bawah kunci baris jurnal, sehingga permintaan serentak tidak menghasilkan DOI ganda.
 */
class DoiGenerator
{
    private const MAX_ATTEMPTS = 50;

    /**
     * Memberi DOI pada artikel bila jurnal punya prefix dan artikel belum punya DOI. DOI yang sudah ada
     * (termasuk yang diketik manual) tidak pernah ditimpa. Mengembalikan metadata, atau null bila tidak ada prefix.
     */
    public function ensure(Submission $submission): ?ArticleMetadata
    {
        return DB::transaction(function () use ($submission): ?ArticleMetadata {
            $journal = Journal::whereKey($submission->journal_id)->lockForUpdate()->firstOrFail();

            if (blank($journal->doi_prefix)) {
                return null;
            }

            $metadata = ArticleMetadata::where('submission_id', $submission->id)->lockForUpdate()->first()
                ?? ArticleMetadata::create(['submission_id' => $submission->id]);

            if (filled($metadata->doi)) {
                return $metadata;
            }

            for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
                $sequence = $journal->doi_sequence + 1;
                $journal->forceFill(['doi_sequence' => $sequence])->save();

                $candidate = $this->format($journal, $sequence);

                // DOI yang sudah diketik manual untuk artikel lain dilewati
                if (! ArticleMetadata::where('doi', $candidate)->exists()) {
                    $metadata->update(['doi' => $candidate]);

                    return $metadata;
                }
            }

            throw new DoiGenerationException('Nomor DOI otomatis tidak dapat dibuat. Isi DOI secara manual.');
        });
    }

    /** Bentuk DOI untuk nomor urut tertentu. */
    public function format(Journal $journal, int $sequence): string
    {
        $abbreviation = Str::lower(preg_replace('/[^A-Za-z0-9]/', '', (string) ($journal->abbreviation ?: $journal->slug)));

        return sprintf('%s/%s.%s.%04d', trim((string) $journal->doi_prefix), $abbreviation !== '' ? $abbreviation : 'jurnal', Wita::date(now(), 'Y'), $sequence);
    }
}
