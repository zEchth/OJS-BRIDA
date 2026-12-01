<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Perbaikan berkas atas naskah yang dikembalikan EIC pada screening, lalu pengiriman ulang. Hanya berkas yang
 * berubah; metadata dan penulis tetap. Setiap aksi satu transaksi dengan baris naskah terkunci, dan berkas lama
 * dihapus dari penyimpanan hanya setelah perubahan tersimpan.
 */
class SubmissionFixer
{
    public const FILES_CHANGED = 'fix_files_changed';

    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /** @throws SubmissionFixBlockedException */
    public function replaceManuscript(Submission $submission, User $author, UploadedFile $upload): void
    {
        $this->changeFiles($submission, $author, function (Submission $locked, Closure $store) use ($author): ?SubmissionFile {
            $manuscript = $locked->files()->where('file_stage', SubmissionFile::STAGE_SUBMISSION)->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->firstOrFail();
            $old        = clone $manuscript;

            $manuscript->update($store() + ['uploaded_by' => $author->id, 'uploaded_at' => now()]);

            return $old;
        }, $upload);
    }

    /** @throws SubmissionFixBlockedException */
    public function addSupplementary(Submission $submission, User $author, UploadedFile $upload): void
    {
        $this->changeFiles($submission, $author, function (Submission $locked, Closure $store) use ($author): ?SubmissionFile {
            if ($locked->files()->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY)->count() >= SubmissionFile::SUPPLEMENTARY_MAX_COUNT) {
                throw new SubmissionFixBlockedException('Berkas pendukung maksimal '.SubmissionFile::SUPPLEMENTARY_MAX_COUNT.'. Hapus salah satu untuk menambah yang baru.', 'file');
            }

            $locked->files()->create($store() + [
                'uploaded_by'         => $author->id,
                'file_stage'          => SubmissionFile::STAGE_SUBMISSION,
                'file_type'           => SubmissionFile::TYPE_SUPPLEMENTARY,
                'visible_to_reviewer' => false,
            ]);

            return null;
        }, $upload);
    }

    /** @throws SubmissionFixBlockedException */
    public function removeSupplementary(Submission $submission, User $author, SubmissionFile $file): void
    {
        $this->changeFiles($submission, $author, function (Submission $locked) use ($file): SubmissionFile {
            $current = $locked->files()->whereKey($file->id)->where('file_stage', SubmissionFile::STAGE_SUBMISSION)->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY)->first();

            if ($current === null) {
                throw new SubmissionFixBlockedException('Berkas ini tidak dapat dihapus.');
            }

            $current->delete();

            return $current;
        });
    }

    /**
     * Mengirim ulang: naskah kembali ke antrean screening dengan tenggat baru. Tanggal kirim pertama tidak berubah.
     *
     * @throws SubmissionFixBlockedException bila belum ada berkas yang diubah sejak dikembalikan
     */
    public function resubmit(Submission $submission, User $author): void
    {
        DB::transaction(function () use ($submission, $author): void {
            $locked = $this->lockReturned($submission, $author);

            if (! self::hasChanges($locked)) {
                throw new SubmissionFixBlockedException('Perbaiki berkas terlebih dahulu. Belum ada berkas yang diubah sejak naskah dikembalikan.', 'resubmit');
            }

            $now = now();

            $locked->update([
                'status'           => SubmissionStatus::Submitted,
                'current_stage'    => DeadlineStage::Screening->value,
                'stage_entered_at' => $now,
                'due_at'           => StageDueDate::for($locked->journal_id, DeadlineStage::Screening, $now),
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $author->id,
                'action'        => 'resubmitted',
                'from_status'   => SubmissionStatus::ReturnedForFix->value,
                'to_status'     => SubmissionStatus::Submitted->value,
            ]);

            $this->notifier->resubmitted($locked);
        });
    }

    /** Ada berkas yang diubah sejak pengembalian terakhir. */
    public static function hasChanges(Submission $submission): bool
    {
        $returnedAt = (int) SubmissionLog::where('submission_id', $submission->id)->where('action', 'returned_for_fix')->max('id');

        return SubmissionLog::where('submission_id', $submission->id)->where('action', self::FILES_CHANGED)->where('id', '>', $returnedAt)->exists();
    }

    /**
     * @param  Closure(Submission, Closure(): array<string, mixed>): ?SubmissionFile  $change  mengembalikan berkas
     *                                                                                         lama yang objeknya harus dihapus
     */
    private function changeFiles(Submission $submission, User $author, Closure $change, ?UploadedFile $upload = null): void
    {
        $stored = null;

        try {
            $obsolete = DB::transaction(function () use ($submission, $author, $change, $upload, &$stored): ?SubmissionFile {
                $locked = $this->lockReturned($submission, $author);

                $obsolete = $change($locked, function () use ($locked, $upload, &$stored): array {
                    return $stored = SubmissionFile::storeUpload($locked, $upload);
                });

                SubmissionLog::create(['submission_id' => $locked->id, 'user_id' => $author->id, 'action' => self::FILES_CHANGED]);

                return $obsolete;
            });
        } catch (Throwable $e) {
            // Objek yang sudah terunggah tidak boleh tertinggal bila transaksinya batal
            if ($stored !== null) {
                Storage::disk($stored['disk'])->delete($stored['storage_path']);
            }

            throw $e;
        }

        $obsolete?->deleteStoredFile();
    }

    /** @throws SubmissionFixBlockedException */
    private function lockReturned(Submission $submission, User $author): Submission
    {
        $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

        if ($locked->author_id !== $author->id || $locked->status !== SubmissionStatus::ReturnedForFix) {
            throw new SubmissionFixBlockedException('Naskah ini tidak sedang menunggu perbaikan.');
        }

        return $locked;
    }
}
