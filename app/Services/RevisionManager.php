<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Revisi naskah oleh author: draft berkas revisi lalu kirim. Setiap aksi berjalan dalam satu transaksi
 * dengan baris naskah terkunci, sehingga unggah, hapus, dan kirim serentak tidak saling menimpa. Revisi
 * yang sudah dikirim final; berkas naskah lama tidak pernah diubah.
 */
class RevisionManager
{
    public const KIND_MANUSCRIPT = SubmissionFile::TYPE_MANUSCRIPT;

    public const KIND_SUPPLEMENTARY = SubmissionFile::TYPE_SUPPLEMENTARY;

    public const KIND_TRACKED_CHANGES = SubmissionFile::TYPE_TRACKED_CHANGES;

    /** Jenis berkas yang hanya boleh satu per revisi (unggah baru mengganti yang lama). */
    private const SINGLE_KINDS = [self::KIND_MANUSCRIPT, self::KIND_TRACKED_CHANGES];

    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Menyimpan berkas draft revisi. Naskah revisi dan versi tracked changes masing-masing hanya satu
     * (mengganti yang lama); berkas pendukung dibatasi jumlahnya.
     *
     * @param  'manuscript'|'supplementary'|'tracked_changes'  $kind
     *
     * @throws RevisionBlockedException
     */
    public function addFile(Submission $submission, User $author, UploadedFile $upload, string $kind): SubmissionFile
    {
        $stored  = null;
        $replace = null;

        try {
            $file = DB::transaction(function () use ($submission, $author, $upload, $kind, &$stored, &$replace): SubmissionFile {
                [$locked, $revision] = $this->lockOpenRevision($submission, $author);

                $existing = $revision->files()->where('file_type', $kind)->get();

                if ($kind === self::KIND_SUPPLEMENTARY && $existing->count() >= SubmissionFile::SUPPLEMENTARY_MAX_COUNT) {
                    throw new RevisionBlockedException('Berkas pendukung maksimal '.SubmissionFile::SUPPLEMENTARY_MAX_COUNT.'. Hapus salah satu untuk menambah yang baru.', 'file');
                }

                $stored = SubmissionFile::storeUpload($locked, $upload);

                if (in_array($kind, self::SINGLE_KINDS, true) && $existing->isNotEmpty()) {
                    $current = $existing->first();
                    $replace = ['disk' => $current->disk, 'storage_path' => $current->storage_path];
                    $current->update($stored + ['uploaded_by' => $author->id, 'uploaded_at' => now()]);

                    return $current;
                }

                return SubmissionFile::create($stored + [
                    'submission_id'       => $locked->id,
                    'revision_id'         => $revision->id,
                    'uploaded_by'         => $author->id,
                    'file_stage'          => SubmissionFile::STAGE_REVISION,
                    'file_type'           => $kind,
                    'visible_to_reviewer' => in_array($kind, self::SINGLE_KINDS, true),
                ]);
            });
        } catch (Throwable $e) {
            if ($stored !== null) {
                Storage::disk($stored['disk'])->delete($stored['storage_path']);
            }

            throw $e;
        }

        if ($replace !== null) {
            Storage::disk($replace['disk'])->delete($replace['storage_path']);
        }

        return $file;
    }

    /**
     * Menghapus berkas pendukung atau tracked changes draft revisi. Naskah revisi hanya bisa diganti, tidak dihapus.
     *
     * @throws RevisionBlockedException
     */
    public function removeFile(Submission $submission, User $author, SubmissionFile $file): void
    {
        DB::transaction(function () use ($submission, $author, $file): void {
            [, $revision] = $this->lockOpenRevision($submission, $author);

            $current = $revision->files()->whereKey($file->id)->whereIn('file_type', [self::KIND_SUPPLEMENTARY, self::KIND_TRACKED_CHANGES])->first();
            if ($current === null) {
                throw new RevisionBlockedException('Berkas ini tidak ditemukan pada revisi Anda.', 'file');
            }

            $current->delete();
            $current->deleteStoredFile();
        });
    }

    /**
     * Mengirim revisi (final): butuh naskah revisi dan balasan untuk reviewer.
     *
     * @throws RevisionBlockedException
     */
    public function submit(Submission $submission, User $author, string $response): SubmissionRevision
    {
        return DB::transaction(function () use ($submission, $author, $response): SubmissionRevision {
            [$locked, $revision] = $this->lockOpenRevision($submission, $author);

            if (! $revision->files()->where('file_type', self::KIND_MANUSCRIPT)->exists()) {
                throw new RevisionBlockedException('Unggah naskah revisi terlebih dahulu.', 'file');
            }

            if (blank($response)) {
                throw new RevisionBlockedException('Balasan untuk reviewer wajib diisi.', 'author_response');
            }

            $now = now();

            $revision->update([
                'status'          => SubmissionRevision::STATUS_SUBMITTED,
                'author_response' => trim($response),
                'submitted_at'    => $now,
            ]);

            $locked->update([
                'status'           => SubmissionStatus::RevisionSubmitted,
                'current_stage'    => DeadlineStage::RevisionCheck->value,
                'stage_entered_at' => $now,
                'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::RevisionCheck, $now),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $author->id,
                'action'        => 'revision_uploaded',
                'from_status'   => SubmissionStatus::RevisionRequired->value,
                'to_status'     => SubmissionStatus::RevisionSubmitted->value,
                'meta'          => ['submission_revision_id' => $revision->id, 'revision_number' => $revision->revision_number],
            ]);

            $this->notifier->revisionSubmitted($locked);

            return $revision;
        });
    }

    /**
     * Mengunci naskah dan mengembalikan revisi yang sedang menunggu author. Penjaga diulang di dalam
     * transaksi: pemilik naskah, status `revision_required`, dan revisi belum dikirim.
     *
     * @return array{0: Submission, 1: SubmissionRevision}
     *
     * @throws RevisionBlockedException
     */
    private function lockOpenRevision(Submission $submission, User $author): array
    {
        $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

        if ($locked->author_id !== $author->id) {
            throw new RevisionBlockedException('Anda bukan pemilik naskah ini.');
        }

        if ($locked->status !== SubmissionStatus::RevisionRequired) {
            throw new RevisionBlockedException('Naskah ini tidak sedang menunggu revisi.');
        }

        $revision = $locked->revisions()->where('status', SubmissionRevision::STATUS_AWAITING_AUTHOR)->latest('revision_number')->lockForUpdate()->first();
        if ($revision === null) {
            throw new RevisionBlockedException('Tidak ada revisi yang menunggu Anda.');
        }

        return [$locked, $revision];
    }
}
