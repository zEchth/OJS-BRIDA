<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Review;
use App\Models\ReviewRevision;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pengiriman review oleh reviewer. Satu transaksi dengan naskah dan review terkunci, sehingga dua klik
 * tidak membuat versi ganda; pengiriman kedua mendapat ReviewBlockedException. Pengiriman pertama = versi 1 dan mewajibkan minimal satu lampiran.
 */
class ReviewSubmitter
{
    public function __construct(private readonly SubmissionNotifier $notifier) {}

    /**
     * @param  array{recommendation: string, comments_to_author: string, comments_to_editor?: string|null}  $data
     *
     * @throws ReviewBlockedException
     */
    public function submit(Review $review, User $reviewer, array $data): void
    {
        DB::transaction(function () use ($review, $reviewer, $data): void {
            [$submission, $locked] = $this->lock($review, $reviewer);

            if ($locked->status === Review::STATUS_COMPLETED) {
                throw new ReviewBlockedException('Review ini sudah dikirim.');
            }

            if ($locked->status !== Review::STATUS_ACCEPTED) {
                throw new ReviewBlockedException('Review hanya dapat dikirim setelah undangan diterima.');
            }

            $this->guardOpen($submission, $locked);

            if (! $locked->files()->exists()) {
                throw new ReviewBlockedException('Unggah minimal satu lampiran review sebelum mengirim review.');
            }

            $values = $this->normalize($data);

            $locked->update($values + ['status' => Review::STATUS_COMPLETED, 'submitted_at' => now()]);

            ReviewRevision::create($values + ['review_id' => $locked->id, 'version_number' => 1, 'files' => $this->filesSnapshot($locked)]);

            SubmissionLog::create([
                'submission_id' => $submission->id,
                'user_id'       => $reviewer->id,
                'action'        => 'review_submitted',
                'description'   => $reviewer->name,
                'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $locked->review_round_id, 'version' => 1],
            ]);

            $this->notifier->reviewSubmitted($submission, $reviewer);
        });
    }

    /**
     * Mengubah review yang sudah dikirim selama ronde terbuka dan naskah masih dalam review. Perubahan
     * menambah satu versi di riwayat (lampiran ikut versi sebelumnya) dan memberi tahu Section Editor;
     * `submitted_at` tidak berubah. Tanpa perubahan isi tidak ada versi baru.
     *
     * @param  array{recommendation: string, comments_to_author: string, comments_to_editor?: string|null}  $data
     * @return bool false bila isi tidak berubah
     *
     * @throws ReviewBlockedException
     */
    public function update(Review $review, User $reviewer, array $data): bool
    {
        return DB::transaction(function () use ($review, $reviewer, $data): bool {
            [$submission, $locked] = $this->lock($review, $reviewer);

            if ($locked->status !== Review::STATUS_COMPLETED) {
                throw new ReviewBlockedException('Review hanya dapat diubah setelah dikirim.');
            }

            $this->guardOpen($submission, $locked);

            $values = $this->normalize($data);

            if ($values === [
                'recommendation'     => $locked->recommendation,
                'comments_to_author' => $locked->comments_to_author,
                'comments_to_editor' => filled($locked->comments_to_editor) ? $locked->comments_to_editor : null,
            ]) {
                return false;
            }

            $latest  = $locked->revisions()->reorder('version_number', 'desc')->first();
            $version = ($latest?->version_number ?? 0) + 1;

            $locked->update($values);

            ReviewRevision::create($values + ['review_id' => $locked->id, 'version_number' => $version, 'files' => $latest?->files ?? []]);

            SubmissionLog::create([
                'submission_id' => $submission->id,
                'user_id'       => $reviewer->id,
                'action'        => 'review_updated',
                'description'   => $reviewer->name,
                'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $locked->review_round_id, 'version' => $version],
            ]);

            $this->notifier->reviewUpdated($submission, $reviewer);

            return true;
        });
    }

    /**
     * Mengunci naskah dan review, lalu memastikan review ini milik reviewer yang perannya masih aktif.
     *
     * @return array{0: Submission, 1: Review}
     *
     * @throws ReviewBlockedException
     */
    public function lock(Review $review, User $reviewer): array
    {
        $submission = Submission::whereKey($review->round->submission_id)->lockForUpdate()->firstOrFail();
        $locked     = Review::whereKey($review->id)->lockForUpdate()->firstOrFail();

        if ($locked->reviewer_id !== $reviewer->id || ! $reviewer->fresh()?->hasRole(RoleSlug::Reviewer, $submission->journal)) {
            throw new ReviewBlockedException('Review ini bukan milik Anda.');
        }

        // Section Editor naskah tidak boleh sekaligus menjadi reviewernya (temuan audit F03)
        if ($submission->section_editor_id === $reviewer->id) {
            throw new ReviewBlockedException('Anda Section Editor naskah ini, sehingga tidak dapat sekaligus mengirim review.');
        }

        return [$submission, $locked];
    }

    /** @throws ReviewBlockedException */
    public function guardOpen(Submission $submission, Review $review): void
    {
        if ($submission->status !== SubmissionStatus::InReview || ! $review->round->isOpen()) {
            throw new ReviewBlockedException('Naskah ini tidak sedang dalam review.');
        }
    }

    /**
     * @param  array{recommendation: string, comments_to_author: string, comments_to_editor?: string|null}  $data
     * @return array{recommendation: string, comments_to_author: string, comments_to_editor: string|null}
     */
    private function normalize(array $data): array
    {
        return [
            'recommendation'     => $data['recommendation'],
            'comments_to_author' => trim($data['comments_to_author']),
            'comments_to_editor' => filled($data['comments_to_editor'] ?? null) ? trim($data['comments_to_editor']) : null,
        ];
    }

    /**
     * Snapshot lampiran yang berlaku sekarang untuk disimpan di sebuah versi.
     *
     * @return list<array{id: int, file_name: string, file_size: int|null}>
     */
    public function filesSnapshot(Review $review): array
    {
        return $review->files()->orderBy('id')->get()
            ->map(fn ($file) => ['id' => $file->id, 'file_name' => $file->file_name, 'file_size' => $file->file_size])
            ->all();
    }

    /**
     * Menambah satu versi karena lampiran berubah pada review yang sudah dikirim: teks sama dengan
     * versi terbaru, daftar lampiran baru. Dipanggil di dalam transaksi pemanggil dengan review terkunci.
     *
     * @param  list<array{id: int, file_name: string, file_size: int|null}>  $files
     */
    public function appendFilesVersion(Submission $submission, Review $locked, User $reviewer, array $files): void
    {
        $version = ($locked->revisions()->max('version_number') ?? 0) + 1;

        ReviewRevision::create([
            'review_id'          => $locked->id,
            'version_number'     => $version,
            'recommendation'     => $locked->recommendation,
            'comments_to_author' => $locked->comments_to_author,
            'comments_to_editor' => $locked->comments_to_editor,
            'files'              => $files,
        ]);

        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $reviewer->id,
            'action'        => 'review_updated',
            'description'   => $reviewer->name,
            'meta'          => ['reviewer_id' => $reviewer->id, 'review_round_id' => $locked->review_round_id, 'version' => $version, 'attachments' => true],
        ]);

        $this->notifier->reviewUpdated($submission, $reviewer);
    }
}
