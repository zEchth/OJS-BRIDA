<?php

namespace App\Services;

use App\Models\Review;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Lampiran review. Sebelum review dikirim lampiran adalah draft (dihapus sungguhan bila dibuang).
 * Sesudah dikirim, tiap tambah/hapus menambah versi di riwayat; berkas yang dihapus tetap tersimpan
 * di tabel dan S3 supaya riwayat versi lama utuh.
 */
class ReviewAttachmentManager
{
    public function __construct(private readonly ReviewSubmitter $submitter) {}

    /**
     * @throws ReviewBlockedException
     */
    public function add(Review $review, User $reviewer, UploadedFile $upload): SubmissionFile
    {
        $stored = null;

        try {
            return DB::transaction(function () use ($review, $reviewer, $upload, &$stored): SubmissionFile {
                [$submission, $locked] = $this->submitter->lock($review, $reviewer);
                $this->guardMutable($submission, $locked);

                if ($locked->currentFiles()->count() >= SubmissionFile::REVIEW_ATTACHMENT_MAX_COUNT) {
                    throw new ReviewBlockedException('Lampiran review maksimal '.SubmissionFile::REVIEW_ATTACHMENT_MAX_COUNT.'. Hapus salah satu untuk menambah yang baru.');
                }

                $stored = SubmissionFile::storeUpload($submission, $upload);

                $file = SubmissionFile::create($stored + [
                    'submission_id'       => $submission->id,
                    'uploaded_by'         => $reviewer->id,
                    'review_round_id'     => $locked->review_round_id,
                    'review_id'           => $locked->id,
                    'file_stage'          => SubmissionFile::STAGE_REVIEW,
                    'file_type'           => SubmissionFile::TYPE_REVIEW_ATTACHMENT,
                    'visible_to_reviewer' => false,
                    'visible_to_author'   => false,
                ]);

                if ($locked->status === Review::STATUS_COMPLETED) {
                    $this->submitter->appendFilesVersion($submission, $locked, $reviewer, [
                        ...$this->latestFiles($locked),
                        ['id' => $file->id, 'file_name' => $file->file_name, 'file_size' => $file->file_size],
                    ]);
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
     * @throws ReviewBlockedException
     */
    public function remove(Review $review, User $reviewer, SubmissionFile $file): void
    {
        DB::transaction(function () use ($review, $reviewer, $file): void {
            [$submission, $locked] = $this->submitter->lock($review, $reviewer);
            $this->guardMutable($submission, $locked);

            if ($file->review_id !== $locked->id || ! $locked->currentFiles()->contains('id', $file->id)) {
                throw new ReviewBlockedException('Lampiran ini tidak ditemukan pada review Anda.');
            }

            if ($locked->status === Review::STATUS_COMPLETED) {
                $remaining = array_values(array_filter($this->latestFiles($locked), fn (array $item) => $item['id'] !== $file->id));

                if ($remaining === []) {
                    throw new ReviewBlockedException('Review yang sudah dikirim harus tetap punya minimal satu lampiran. Unggah lampiran pengganti dahulu sebelum menghapus yang ini.');
                }

                $this->submitter->appendFilesVersion($submission, $locked, $reviewer, $remaining);

                return;
            }

            $file->delete();
            $file->deleteStoredFile();
        });
    }

    /**
     * Daftar lampiran pada versi terbaru review yang sudah dikirim.
     *
     * @return list<array{id: int, file_name: string, file_size: int|null}>
     */
    private function latestFiles(Review $review): array
    {
        return array_values($review->revisions()->reorder('version_number', 'desc')->first()?->files ?? []);
    }

    /**
     * Lampiran hanya bisa diubah saat review diterima (draft) atau sudah dikirim, selama ronde terbuka
     * dan naskah masih dalam review.
     *
     * @throws ReviewBlockedException
     */
    private function guardMutable($submission, Review $review): void
    {
        if (! in_array($review->status, [Review::STATUS_ACCEPTED, Review::STATUS_COMPLETED], true)) {
            throw new ReviewBlockedException('Lampiran hanya dapat diubah setelah undangan diterima.');
        }

        $this->submitter->guardOpen($submission, $review);
    }
}
