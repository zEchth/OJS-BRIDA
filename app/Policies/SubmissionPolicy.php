<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;

/**
 * Aturan akses naskah. Fase 4: hanya pemilik (pengirim, kolom author_id).
 *
 * Fase 5+ menambah aturan EIC dan Section Editor lewat method baru atau `before()`/`||` pada
 * ability yang relevan, tanpa mengubah aturan pemilik di `isOwner()`.
 * Otorisasi tidak membaca peran aktif di sesi (keputusan desain 9). Kelayakan mengirim ke sebuah
 * jurnal (jurnal aktif + peran Author aktif) diperiksa oleh alur wizard, bukan oleh Policy ini.
 */
class SubmissionPolicy
{
    /** Melihat detail naskah. */
    public function view(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission);
    }

    /** Mengunduh berkas milik naskah ini. */
    public function downloadFile(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission);
    }

    /** Mengubah naskah lewat wizard: hanya pemilik dan hanya selama draft. */
    public function update(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission) && $submission->isDraft();
    }

    /** Menghapus naskah: hanya draft (naskah terkirim ditarik, tidak dihapus). */
    public function delete(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission) && $submission->isDraft();
    }

    /**
     * Menarik naskah terkirim. Draft tidak ditarik tetapi dihapus; status lain mengikuti
     * SubmissionStatus::allowedNext() (belum diterima).
     */
    public function withdraw(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission)
            && ! $submission->isDraft()
            && $submission->status->canTransitionTo(SubmissionStatus::Withdrawn);
    }

    private function isOwner(User $user, Submission $submission): bool
    {
        return $submission->author_id === $user->id;
    }
}
