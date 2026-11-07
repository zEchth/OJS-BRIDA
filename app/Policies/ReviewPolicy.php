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

    /** Menambah atau menghapus lampiran: sebelum dikirim sama dengan hak kirim, sesudahnya sama dengan hak ubah. */
    public function manageAttachments(User $user, Review $review): bool
    {
        return $this->submit($user, $review) || $this->edit($user, $review);
    }

    /** Mengunduh lampiran review sendiri (termasuk yang sudah dihapus dari versi terbaru): hak membaca ditambah berkas milik review ini. */
    public function downloadAttachment(User $user, Review $review, SubmissionFile $file): bool
    {
        return $this->view($user, $review)
            && $file->review_id === $review->id
            && $file->file_stage === SubmissionFile::STAGE_REVIEW;
    }

    /** Mengunduh berkas: hak membaca ditambah berkas milik naskah ini, tahap submission, dan terlihat reviewer. */
    public function downloadFile(User $user, Review $review, SubmissionFile $file): bool
    {
        if (! $this->view($user, $review)
            || $file->submission_id !== $review->round->submission_id
            || ! $file->visible_to_reviewer) {
            return false;
        }

        // Ronde ulang hanya melihat berkas revisi pemicunya; ronde pertama hanya berkas naskah awal
        $revision = $review->round->triggeringRevision();

        return $revision === null
            ? $file->file_stage === SubmissionFile::STAGE_SUBMISSION
            : $file->file_stage === SubmissionFile::STAGE_REVISION && $file->revision_id === $revision->id;
    }
}
