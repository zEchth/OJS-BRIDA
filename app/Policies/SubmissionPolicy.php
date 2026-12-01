<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use App\Models\User;

/**
 * Aturan akses naskah. Fase 4: hanya pemilik (pengirim, kolom author_id).
 * Fase 5: EIC aktif di jurnal naskah lewat ability `*AsEditor` terpisah; aturan pemilik tidak berubah.
 * Fase 6: Section Editor yang ditugaskan (ability `*AsSectionEditor`). Admin Jurnal dan Admin Sistem sengaja tanpa akses (keputusan 11).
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

    /** Memperbaiki berkas dan mengirim ulang: pemilik, selama naskah dikembalikan EIC pada screening. */
    public function fixFiles(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission) && $submission->status === SubmissionStatus::ReturnedForFix;
    }

    /** Menghapus naskah: hanya draft (naskah terkirim ditarik, tidak dihapus). */
    public function delete(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission) && $submission->isDraft();
    }

    /**
     * Menarik naskah terkirim. Draft tidak ditarik tetapi dihapus; status lain hanya selama belum diterima
     * (SubmissionStatus::canBeWithdrawnByAuthor()).
     */
    public function withdraw(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission)
            && ! $submission->isDraft()
            && $submission->status->canBeWithdrawnByAuthor();
    }

    /** Melihat naskah terkirim di sisi editorial: EIC aktif di jurnal naskah ini. Draft tidak pernah terlihat. */
    public function viewAsEditor(User $user, Submission $submission): bool
    {
        return ! $submission->isDraft()
            && $user->hasRole(RoleSlug::Eic, $submission->journal);
    }

    /** Mengunduh berkas naskah di sisi editorial; sama dengan hak melihat. */
    public function downloadFileAsEditor(User $user, Submission $submission): bool
    {
        return $this->viewAsEditor($user, $submission);
    }

    /**
     * Memutuskan screening: EIC aktif di jurnal naskah yang bukan penulis naskah itu (konflik
     * kepentingan). Status naskah sengaja tidak dicek di sini: EIC kedua yang terlambat mendapat
     * pesan "sudah diputuskan", bukan 403; keputusan yang sebenarnya dijaga di ScreeningDecider.
     */
    public function screen(User $user, Submission $submission): bool
    {
        return $this->viewAsEditor($user, $submission) && ! $submission->isWrittenBy($user);
    }

    /**
     * Melihat naskah sebagai Section Editor: yang ditugaskan pada naskah ini, peran SE aktif di
     * jurnal naskah, dan bukan penulis naskah itu (konflik kepentingan). Draft tidak pernah terlihat.
     */
    public function viewAsSectionEditor(User $user, Submission $submission): bool
    {
        return ! $submission->isDraft()
            && $submission->section_editor_id === $user->id
            && $user->hasRole(RoleSlug::SectionEditor, $submission->journal)
            && ! $submission->isWrittenBy($user);
    }

    /** Mengunduh berkas naskah sebagai Section Editor; sama dengan hak melihat. */
    public function downloadFileAsSectionEditor(User $user, Submission $submission): bool
    {
        return $this->viewAsSectionEditor($user, $submission);
    }

    /**
     * Melihat isi review di sisi editorial (identitas reviewer, komentar rahasia untuk editor, lampiran, rekomendasi,
     * riwayat dengan pelaku): EIC yang bukan penulis naskah. EIC yang penulis tetap bisa membuka naskahnya di sisi
     * editorial, tetapi tanpa data review agar double-blind terjaga (temuan audit F04).
     */
    public function viewReviewsAsEditor(User $user, Submission $submission): bool
    {
        return $this->viewAsEditor($user, $submission) && ! $submission->isWrittenBy($user);
    }

    /** Mengunduh lampiran review sebagai EIC: hak melihat isi review; pemeriksaan berkas ada di controller. */
    public function downloadReviewFileAsEditor(User $user, Submission $submission): bool
    {
        return $this->viewReviewsAsEditor($user, $submission);
    }

    /** Mengunduh lampiran review sebagai Section Editor: hak melihat naskah; pemeriksaan berkas ada di controller. */
    public function downloadReviewFileAsSectionEditor(User $user, Submission $submission): bool
    {
        return $this->viewAsSectionEditor($user, $submission);
    }

    /** Mengelola reviewer (undang, batalkan): Section Editor yang bertugas, selama naskah dalam review. */
    public function manageReviews(User $user, Submission $submission): bool
    {
        return $this->viewAsSectionEditor($user, $submission)
            && $submission->status === SubmissionStatus::InReview;
    }

    /**
     * Mengunggah dan mengirim revisi: pemilik naskah, selama naskah `revision_required` dan ada putaran
     * revisi yang menunggu author.
     */
    public function revise(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission)
            && $submission->status === SubmissionStatus::RevisionRequired
            && $submission->revisions()->where('status', SubmissionRevision::STATUS_AWAITING_AUTHOR)->exists();
    }

    /**
     * Memutuskan naskah sesudah review: EIC aktif di jurnal naskah, bukan penulis naskah itu, selama
     * naskah dalam review atau menunggu keputusan.
     */
    public function decide(User $user, Submission $submission): bool
    {
        return $this->screen($user, $submission)
            && in_array($submission->status, [SubmissionStatus::InReview, SubmissionStatus::AwaitingDecision], true);
    }

    /** Memeriksa revisi: Section Editor yang bertugas, selama naskah `revision_submitted`. */
    public function checkRevision(User $user, Submission $submission): bool
    {
        return $this->viewAsSectionEditor($user, $submission)
            && $submission->status === SubmissionStatus::RevisionSubmitted;
    }

    /** Mengirim rekomendasi ke EIC: Section Editor yang bertugas, selama naskah dalam review. */
    public function sendRecommendation(User $user, Submission $submission): bool
    {
        return $this->manageReviews($user, $submission);
    }

    /**
     * Melihat halaman copyediting sebagai editor: EIC aktif di jurnal naskah atau Section Editor yang
     * bertugas (keduanya bukan penulis naskah), selama naskah di copyediting atau production.
     */
    public function viewCopyediting(User $user, Submission $submission): bool
    {
        return ($this->screen($user, $submission) || $this->viewAsSectionEditor($user, $submission))
            && in_array($submission->status, [SubmissionStatus::InCopyediting, SubmissionStatus::InProduction, SubmissionStatus::Scheduled, SubmissionStatus::Published], true);
    }

    /**
     * Melihat tab Produksi: EIC aktif di jurnal naskah atau Section Editor yang bertugas (bukan penulis
     * naskah), sejak naskah masuk production.
     */
    public function viewProduction(User $user, Submission $submission): bool
    {
        return ($this->screen($user, $submission) || $this->viewAsSectionEditor($user, $submission))
            && in_array($submission->status, [SubmissionStatus::InProduction, SubmissionStatus::Scheduled, SubmissionStatus::Published], true);
    }

    /** Mengubah galley dan metadata: sama dengan hak melihat, tetapi hanya sebelum artikel terbit. */
    public function editProduction(User $user, Submission $submission): bool
    {
        return $this->viewProduction($user, $submission)
            && in_array($submission->status, [SubmissionStatus::InProduction, SubmissionStatus::Scheduled], true);
    }

    /**
     * Mengirim galley ke author untuk diperiksa (sekali): sama dengan hak mengubah produksi, hanya saat naskah
     * di production dan belum pernah dikirim.
     */
    public function sendProof(User $user, Submission $submission): bool
    {
        return $this->editProduction($user, $submission)
            && $submission->status === SubmissionStatus::InProduction
            && $submission->productionProof === null;
    }

    /** Melihat dan mengunduh galley yang dikirim untuk diperiksa: pemilik naskah, setelah galley dikirim kepadanya. */
    public function viewProof(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission)
            && $submission->productionProof !== null;
    }

    /** Menjawab pemeriksaan galley (setuju atau minta perbaikan, sekali): pemilik naskah, selama di production dan belum dijawab. */
    public function answerProof(User $user, Submission $submission): bool
    {
        return $this->viewProof($user, $submission)
            && $submission->status === SubmissionStatus::InProduction
            && $submission->productionProof->response === null;
    }

    /** Melihat XML deposit Crossref (tanpa mengirimnya): EIC jurnal, untuk artikel yang sudah di tahap production atau sesudahnya. */
    public function previewCrossrefXml(User $user, Submission $submission): bool
    {
        return in_array($submission->status, [SubmissionStatus::InProduction, SubmissionStatus::Scheduled, SubmissionStatus::Published], true)
            && $user->hasRole(RoleSlug::Eic, $submission->journal);
    }

    /** Mendaftarkan atau mengirim ulang DOI ke Crossref: EIC jurnal, untuk artikel yang sudah terbit. */
    public function registerDoi(User $user, Submission $submission): bool
    {
        return $submission->status === SubmissionStatus::Published
            && $user->hasRole(RoleSlug::Eic, $submission->journal);
    }

    /**
     * Memperpanjang tenggat: EIC aktif di jurnal naskah atau Section Editor yang bertugas (keduanya bukan
     * penulis naskah), selama naskah masih berjalan.
     */
    public function extendDeadline(User $user, Submission $submission): bool
    {
        return ($this->screen($user, $submission) || $this->viewAsSectionEditor($user, $submission))
            && in_array($submission->status->value, SubmissionStatus::active(), true);
    }

    /**
     * Mengganti Section Editor: EIC aktif atau Admin Jurnal aktif di jurnal naskah (bukan penulis naskah),
     * pada naskah yang sudah punya Section Editor dan masih berjalan.
     */
    public function reassignSectionEditor(User $user, Submission $submission): bool
    {
        $isAdmin = $user->hasRole(RoleSlug::JournalAdmin, $submission->journal) && ! $submission->isWrittenBy($user);

        return ($this->screen($user, $submission) || $isAdmin)
            && $submission->section_editor_id !== null
            && in_array($submission->status->value, SubmissionStatus::active(), true);
    }

    /** Menugaskan atau mengganti Copy Editor: sama dengan hak melihat, tetapi hanya selama naskah di copyediting. */
    public function assignCopyEditor(User $user, Submission $submission): bool
    {
        return $this->viewCopyediting($user, $submission)
            && $submission->status === SubmissionStatus::InCopyediting;
    }

    /**
     * Membuka tugas copyediting sebagai Copy Editor: yang ditugaskan pada naskah ini, peran Copy Editor
     * aktif di jurnal naskah, dan bukan penulis naskah itu. Naskah yang sudah lewat copyediting tetap
     * bisa dibuka (riwayat), naskah yang dihentikan tidak.
     */
    public function viewAsCopyEditor(User $user, Submission $submission): bool
    {
        return $submission->copyediting?->copyeditor_id === $user->id
            && $user->hasRole(RoleSlug::CopyEditor, $submission->journal)
            && ! $submission->isWrittenBy($user)
            && in_array($submission->status, Copyediting::taskVisibleStatuses(), true);
    }

    /** Mengunduh naskah final dan hasil sunting sendiri; sama dengan hak membuka tugas. */
    public function downloadFileAsCopyEditor(User $user, Submission $submission): bool
    {
        return $this->viewAsCopyEditor($user, $submission);
    }

    /**
     * Mengunggah, menghapus, dan mengirim hasil sunting: Copy Editor yang bertugas, selama naskah di
     * copyediting dan tugas dalam fase menyusun (sebelum dikirim ke author) atau memperbaiki (author
     * meminta perbaikan dan perbaikan belum dikirim).
     */
    public function editCopyedit(User $user, Submission $submission): bool
    {
        return $this->viewAsCopyEditor($user, $submission)
            && $submission->status === SubmissionStatus::InCopyediting
            && in_array($submission->copyediting?->phase(), [Copyediting::PHASE_DRAFTING, Copyediting::PHASE_CORRECTING], true);
    }

    /**
     * Menutup copyediting: Section Editor yang bertugas atau EIC (bukan penulis naskah), hanya setelah
     * author menjawab dan, bila author meminta perbaikan, setelah perbaikan dikirim.
     */
    public function closeCopyediting(User $user, Submission $submission): bool
    {
        return $this->assignCopyEditor($user, $submission)
            && $submission->copyediting?->phase() === Copyediting::PHASE_AWAITING_CLOSE;
    }

    /** Melihat dan mengunduh hasil sunting sebagai author: pemilik naskah, setelah Copy Editor mengirimnya. */
    public function viewCopyedit(User $user, Submission $submission): bool
    {
        return $this->isOwner($user, $submission)
            && $submission->copyediting?->sent_to_author_at !== null;
    }

    /**
     * Menjawab hasil sunting (setuju atau minta perbaikan, sekali): pemilik naskah, selama naskah di
     * copyediting, hasil sunting sudah dikirim, dan belum dijawab.
     */
    public function answerCopyedit(User $user, Submission $submission): bool
    {
        return $this->viewCopyedit($user, $submission)
            && $submission->status === SubmissionStatus::InCopyediting
            && $submission->copyediting->author_response === null;
    }

    /**
     * Menghentikan naskah yang sudah diterima tetapi belum terbit (copyediting, production, terjadwal): EIC
     * aktif di jurnal naskah (bukan penulis naskah itu) atau Admin Jurnal jurnal itu. Admin Jurnal hanya
     * menghentikan, tanpa akses isi naskah. Admin Sistem tidak termasuk.
     */
    public function terminate(User $user, Submission $submission): bool
    {
        if (! $submission->status->canBeTerminated()) {
            return false;
        }

        if ($user->hasRole(RoleSlug::JournalAdmin, $submission->journal) && ! $submission->isWrittenBy($user)) {
            return true;
        }

        return $user->hasRole(RoleSlug::Eic, $submission->journal) && ! $submission->isWrittenBy($user);
    }

    private function isOwner(User $user, Submission $submission): bool
    {
        return $submission->author_id === $user->id;
    }
}
