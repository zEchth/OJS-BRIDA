<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pekerjaan Copy Editor: unggah hasil sunting, hapus, lalu kirim ke author. Setiap aksi berjalan dalam
 * satu transaksi dengan baris naskah terkunci, sehingga unggah, hapus, dan kirim serentak tidak saling
 * menimpa. Setelah dikirim, berkas terkunci.
 */
class CopyeditManager
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * Menyimpan satu berkas hasil sunting. Unggahan pertama mengubah status tugas menjadi `in_progress`.
     *
     * @throws CopyeditingBlockedException
     */
    public function addFile(Submission $submission, User $copyeditor, UploadedFile $upload): SubmissionFile
    {
        $stored = null;

        try {
            return DB::transaction(function () use ($submission, $copyeditor, $upload, &$stored): SubmissionFile {
                [$locked, $copyediting] = $this->lockOpenTask($submission, $copyeditor);

                if ($locked->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->count() >= SubmissionFile::COPYEDIT_MAX_COUNT) {
                    throw new CopyeditingBlockedException('Hasil sunting maksimal '.SubmissionFile::COPYEDIT_MAX_COUNT.' berkas. Hapus salah satu untuk menambah yang baru.', 'file');
                }

                $stored = SubmissionFile::storeUpload($locked, $upload);

                $file = SubmissionFile::create($stored + [
                    'version_number'      => $copyediting->phase() === Copyediting::PHASE_CORRECTING ? SubmissionFile::COPYEDIT_CORRECTION_VERSION : 1,
                    'submission_id'       => $locked->id,
                    'uploaded_by'         => $copyeditor->id,
                    'file_stage'          => SubmissionFile::STAGE_COPYEDIT,
                    'file_type'           => SubmissionFile::TYPE_COPYEDITED,
                    'visible_to_reviewer' => false,
                    'visible_to_author'   => false,
                ]);

                if ($copyediting->status === Copyediting::STATUS_ASSIGNED) {
                    $copyediting->update(['status' => Copyediting::STATUS_IN_PROGRESS]);
                }

                return $file;
            });
        } catch (Throwable $e) {
            if ($stored !== null) {
                Storage::disk($stored['disk'])->delete($stored['storage_path']);
            }

            throw $e;
        }
    }

    /**
     * Menghapus berkas hasil sunting yang belum dikirim ke author.
     *
     * @throws CopyeditingBlockedException
     */
    public function removeFile(Submission $submission, User $copyeditor, SubmissionFile $file): void
    {
        $removed = DB::transaction(function () use ($submission, $copyeditor, $file): SubmissionFile {
            [$locked, $copyediting] = $this->lockOpenTask($submission, $copyeditor);

            // Pada fase perbaikan, berkas yang sudah dikirim ke author terkunci; hanya berkas perbaikan (versi 2) yang boleh dihapus
            $current = $locked->files()->whereKey($file->id)->where('file_stage', SubmissionFile::STAGE_COPYEDIT)
                ->when($copyediting->phase() === Copyediting::PHASE_CORRECTING, fn ($query) => $query->where('version_number', SubmissionFile::COPYEDIT_CORRECTION_VERSION))
                ->first();
            if ($current === null) {
                throw new CopyeditingBlockedException('Berkas ini tidak ditemukan pada tugas Anda.', 'file');
            }

            $current->delete();

            return $current;
        });

        // Objek S3 dihapus setelah commit agar kegagalan transaksi tidak meninggalkan baris tanpa berkas
        $removed->deleteStoredFile();
    }

    /**
     * Mengirim hasil sunting ke author (sekali). Butuh minimal satu berkas; berkas menjadi terlihat author.
     *
     * @throws CopyeditingBlockedException
     */
    public function sendToAuthor(Submission $submission, User $copyeditor, ?string $notes): Copyediting
    {
        return DB::transaction(function () use ($submission, $copyeditor, $notes): Copyediting {
            [$locked, $copyediting] = $this->lockOpenTask($submission, $copyeditor);

            if ($copyediting->phase() !== Copyediting::PHASE_DRAFTING) {
                throw new CopyeditingBlockedException('Hasil sunting sudah dikirim ke author.');
            }

            $files = $locked->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->get();
            if ($files->isEmpty()) {
                throw new CopyeditingBlockedException('Unggah minimal satu berkas hasil sunting sebelum mengirim ke author.', 'file');
            }

            $copyediting->update([
                'status'            => Copyediting::STATUS_IN_PROGRESS,
                'copyeditor_notes'  => filled($notes) ? trim($notes) : null,
                'sent_to_author_at' => now(),
            ]);

            $locked->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->update(['visible_to_author' => true]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $copyeditor->id,
                'action'        => 'copyedit_sent',
                'description'   => $files->count().' berkas',
                'meta'          => ['copyediting_id' => $copyediting->id, 'file_count' => $files->count()],
            ]);

            $this->notifier->copyeditSent($locked);

            return $copyediting;
        });
    }

    /**
     * Mengirim perbaikan ke Section Editor (sekali), hanya bila author meminta perbaikan. Butuh minimal
     * satu berkas perbaikan baru.
     *
     * @throws CopyeditingBlockedException
     */
    public function sendRevision(Submission $submission, User $copyeditor): Copyediting
    {
        return DB::transaction(function () use ($submission, $copyeditor): Copyediting {
            [$locked, $copyediting] = $this->lockOpenTask($submission, $copyeditor);

            if ($copyediting->phase() !== Copyediting::PHASE_CORRECTING) {
                throw new CopyeditingBlockedException('Perbaikan hanya dapat dikirim setelah author meminta perbaikan.');
            }

            $files = $locked->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->where('version_number', SubmissionFile::COPYEDIT_CORRECTION_VERSION)->get();
            if ($files->isEmpty()) {
                throw new CopyeditingBlockedException('Unggah minimal satu berkas perbaikan sebelum mengirim.', 'file');
            }

            $copyediting->update(['revision_sent_at' => now()]);

            // Berkas perbaikan terlihat author setelah dikirim, agar author bisa melihat hasil akhir yang ia minta
            $locked->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->where('version_number', SubmissionFile::COPYEDIT_CORRECTION_VERSION)->update(['visible_to_author' => true]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $copyeditor->id,
                'action'        => 'copyedit_revision_sent',
                'description'   => $files->count().' berkas',
                'meta'          => ['copyediting_id' => $copyediting->id, 'file_count' => $files->count()],
            ]);

            $this->notifier->copyeditRevisionSent($locked);

            return $copyediting;
        });
    }

    /**
     * Mengunci naskah dan tugasnya. Penjaga diulang di dalam transaksi: Copy Editor yang bertugas,
     * naskah masih di copyediting, dan tugas masih menyusun hasil sunting atau memperbaiki.
     *
     * @return array{0: Submission, 1: Copyediting}
     *
     * @throws CopyeditingBlockedException
     */
    private function lockOpenTask(Submission $submission, User $copyeditor): array
    {
        $locked      = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
        $copyediting = Copyediting::where('submission_id', $locked->id)->lockForUpdate()->first();

        if ($copyediting === null
            || $copyediting->copyeditor_id !== $copyeditor->id
            || ! ($copyeditor->fresh()?->hasRole(RoleSlug::CopyEditor, $locked->journal) ?? false)
            || $locked->isWrittenBy($copyeditor)) {
            throw new CopyeditingBlockedException('Anda bukan Copy Editor yang bertugas pada naskah ini.');
        }

        if ($locked->status !== SubmissionStatus::InCopyediting) {
            throw new CopyeditingBlockedException('Naskah ini tidak sedang dalam tahap copyediting.');
        }

        if (! in_array($copyediting->phase(), [Copyediting::PHASE_DRAFTING, Copyediting::PHASE_CORRECTING], true)) {
            throw new CopyeditingBlockedException('Hasil sunting sudah dikirim sehingga tidak dapat diubah.');
        }

        return [$locked, $copyediting];
    }
}
