<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Review;
use App\Models\SubmissionFile;
use App\Models\User;

/**
 * Akses reviewer ke naskah yang ia telaah, berdasarkan baris `reviews` miliknya. Naskah baru terbuka
 * setelah undangan diterima (`accepted`), dan tetap terbaca sesudah review dikirim (`completed`).
 * Selama `accepted`, naskah harus masih dalam review. Peran Reviewer harus masih aktif di jurnal naskah.
 * Berkas yang bisa diunduh hanya yang ditandai `visible_to_reviewer` (double-blind).
 */
class ReviewPolicy
{
    /** Membaca naskah versi aman reviewer. */
    public function view(User $user, Review $review): bool
    {
        $submission = $review->round->submission;

        if ($review->reviewer_id !== $user->id || ! $user->hasRole(RoleSlug::Reviewer, $submission->journal)) {
            return false;
        }

        return match ($review->status) {
            Review::STATUS_COMPLETED => true,
            Review::STATUS_ACCEPTED  => $submission->status === SubmissionStatus::InReview && $review->round->isOpen(),
            default                  => false,
        };
    }

    /** Mengirim review: undangan sudah diterima, belum dikirim, naskah masih dalam review di ronde terbuka. */
    public function submit(User $user, Review $review): bool
    {
        return $review->status === Review::STATUS_ACCEPTED && $this->view($user, $review);
    }

    /**
     * Mengubah review yang sudah dikirim: milik reviewer, peran aktif, dan hanya selama ronde terbuka
     * dan naskah masih dalam review (setelah itu terkunci).
     */
    public function edit(User $user, Review $review): bool
    {
        $submission = $review->round->submission;

        return $review->status === Review::STATUS_COMPLETED
            && $review->reviewer_id === $user->id
            && $user->hasRole(RoleSlug::Reviewer, $submission->journal)
            && $submission->status === SubmissionStatus::InReview
            && $review->round->isOpen();
    }

    /** Mengunduh berkas: hak membaca ditambah berkas milik naskah ini, tahap submission, dan terlihat reviewer. */
    public function downloadFile(User $user, Review $review, SubmissionFile $file): bool
    {
        return $this->view($user, $review)
            && $file->submission_id === $review->round->submission_id
            && $file->file_stage === 'submission'
            && $file->visible_to_reviewer;
    }
}
