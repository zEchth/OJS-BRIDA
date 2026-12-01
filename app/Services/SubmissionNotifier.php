<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Models\Copyediting;
use App\Models\Issue;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Wita;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Notifikasi in-app untuk kejadian pada naskah. Dipanggil dari dalam transaksi service yang
 * mengubah naskah, sehingga notifikasi hanya ada bila perubahannya berhasil (dan tidak ganda pada
 * permintaan ulang). Email dan pengingat menyusul di Fase 9.
 *
 * Isi notifikasi untuk author tidak pernah memuat identitas EIC atau catatan internal.
 */
class SubmissionNotifier
{
    /** Naskah baru masuk: ke semua EIC aktif di jurnalnya, kecuali bila EIC itu penulisnya sendiri. */
    public function submitted(Submission $submission): void
    {
        $this->activeEics($submission)
            ->reject(fn (User $eic) => $submission->isWrittenBy($eic))
            ->each(fn (User $eic) => $this->notify(
                $eic,
                $submission,
                'submission_received',
                'Naskah baru menunggu screening',
                "{$submission->display_id}: {$submission->display_title}"
            ));
    }

    /** Naskah diteruskan ke review: ke Section Editor yang ditugaskan dan ke author. */
    public function sentToReview(Submission $submission, User $sectionEditor): void
    {
        $this->notify(
            $sectionEditor,
            $submission,
            'editor_assigned',
            'Anda ditugaskan pada sebuah naskah',
            "{$submission->display_id}: {$submission->display_title}"
        );

        $this->notify(
            $submission->author,
            $submission,
            'submission_in_review',
            'Naskah Anda diteruskan ke review',
            "{$submission->display_id}: {$submission->display_title} lolos screening dan masuk tahap review."
        );
    }

    /** Desk reject: ke author. Alasan lengkap dibaca di detail naskah, bukan di notifikasi. */
    public function deskRejected(Submission $submission): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'desk_rejected',
            'Naskah Anda ditolak pada tahap screening',
            "{$submission->display_id}: {$submission->display_title}. Buka detail naskah untuk membaca alasannya."
        );
    }

    /** Dikembalikan untuk diperbaiki: ke author. Catatan EIC dibaca di detail naskah, bukan di notifikasi. */
    public function returnedForFix(Submission $submission): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'submission_returned',
            'Naskah Anda dikembalikan untuk diperbaiki',
            "{$submission->display_id}: {$submission->display_title}. Buka detail naskah untuk membaca catatannya, perbaiki berkas, lalu kirim ulang."
        );
    }

    /** Author mengirim ulang naskah yang diperbaiki: ke semua EIC aktif yang bukan penulisnya. */
    public function resubmitted(Submission $submission): void
    {
        $this->activeEics($submission)
            ->reject(fn (User $eic) => $submission->isWrittenBy($eic))
            ->each(fn (User $eic) => $this->notify(
                $eic,
                $submission,
                'submission_resubmitted',
                'Naskah dikirim ulang, menunggu screening',
                "{$submission->display_id}: {$submission->display_title}"
            ));
    }

    /** Undangan review: ke reviewer. Hanya judul dan ID naskah; tidak ada data author (double-blind). */
    public function reviewerInvited(Submission $submission, User $reviewer): void
    {
        $this->notify(
            $reviewer,
            $submission,
            'reviewer_invited',
            'Anda diundang menelaah sebuah naskah',
            "{$submission->display_id}: {$submission->display_title}"
        );
    }

    /** Section Editor diganti: ke Section Editor baru (penugasan) dan ke yang lama (tidak lagi bertugas). */
    public function sectionEditorReassigned(Submission $submission, User $new, ?User $previous): void
    {
        $subject = "{$submission->display_id}: {$submission->display_title}";

        $this->notify($new, $submission, 'editor_assigned', 'Anda ditugaskan pada sebuah naskah', "{$subject}. Anda menggantikan Section Editor sebelumnya; review yang berjalan kini Anda tangani.");

        if ($previous !== null) {
            $this->notify($previous, $submission, 'editor_reassigned', 'Penugasan naskah dialihkan', "{$subject} kini ditangani Section Editor lain. Anda tidak perlu mengerjakannya lagi.");
        }
    }

    /** Undangan lewat batas jawab dibatalkan otomatis: ke reviewer dan Section Editor naskah. */
    public function invitationExpired(Submission $submission, User $reviewer): void
    {
        $subject = "{$submission->display_id}: {$submission->display_title}";

        $this->notify(
            $reviewer,
            $submission,
            'invitation_expired',
            'Undangan review kedaluwarsa',
            "Undangan menelaah {$subject} dibatalkan karena tidak dijawab sampai batas waktu."
        );

        $this->notifyEditor(
            $submission,
            'invitation_expired',
            'Undangan reviewer dibatalkan otomatis',
            "Undangan untuk {$reviewer->name} pada {$subject} dibatalkan karena lewat batas jawab. Undang reviewer lain."
        );
    }

    /**
     * Tenggat diperpanjang: ke pemegang tindakan tahap itu dan ke Section Editor bila pelakunya EIC.
     * Hanya tanggal baru; alasan perpanjangan tidak pernah ikut (hanya terlihat staf editorial).
     */
    public function deadlineExtended(Submission $submission, DeadlineStage $stage, Carbon $newDue, User $actor, ?User $holder): void
    {
        $subject = "{$submission->display_id}: {$submission->display_title}";
        $date    = Wita::date($newDue);

        if ($holder !== null && $holder->id !== $actor->id) {
            $this->notify($holder, $submission, 'deadline_extended', "Tenggat {$stage->label()} diperpanjang", "{$subject}. Tenggat baru {$date}.");
        }

        $editor = $submission->activeSectionEditor();

        if ($editor !== null && $editor->id !== $actor->id && $editor->id !== $holder?->id) {
            $this->notify(
                $editor,
                $submission,
                'deadline_extended',
                "Tenggat {$stage->label()} diperpanjang",
                "{$actor->name} memperpanjang tenggat {$stage->label()} {$subject} sampai {$date}."
            );
        }
    }

    /** Reviewer menerima undangan: ke Section Editor naskah. */
    public function reviewAccepted(Submission $submission, User $reviewer): void
    {
        $this->notifyEditor(
            $submission,
            'review_accepted',
            'Reviewer menerima undangan',
            "{$reviewer->name} menerima undangan review {$submission->display_id}: {$submission->display_title}"
        );
    }

    /** Reviewer menolak undangan: ke Section Editor naskah. Alasan dibaca di detail naskah. */
    public function reviewDeclined(Submission $submission, User $reviewer): void
    {
        $this->notifyEditor(
            $submission,
            'review_declined',
            'Reviewer menolak undangan',
            "{$reviewer->name} menolak undangan review {$submission->display_id}: {$submission->display_title}. Pilih reviewer lain."
        );
    }

    /** Reviewer mengirim review: ke Section Editor naskah. Isi review dibaca di detail naskah, bukan di notifikasi. */
    public function reviewSubmitted(Submission $submission, User $reviewer): void
    {
        $this->notifyEditor(
            $submission,
            'review_submitted',
            'Review masuk',
            "{$reviewer->name} mengirim review {$submission->display_id}: {$submission->display_title}"
        );
    }

    /** Reviewer mengubah review yang sudah dikirim: ke Section Editor naskah. Perubahan dibaca di riwayat versi. */
    public function reviewUpdated(Submission $submission, User $reviewer): void
    {
        $this->notifyEditor(
            $submission,
            'review_updated',
            'Review diperbarui',
            "{$reviewer->name} memperbarui review {$submission->display_id}: {$submission->display_title}"
        );
    }

    /** Keputusan EIC sesudah review: ke author. Isi keputusan dibaca di detail naskah. */
    public function decisionMade(Submission $submission, string $decision): void
    {
        $title = match ($decision) {
            'accept' => 'Naskah Anda diterima',
            'reject' => 'Naskah Anda ditolak',
            default  => 'Keputusan editor untuk naskah Anda',
        };

        $this->notify(
            $submission->author,
            $submission,
            'decision_made',
            $title,
            "{$submission->display_id}: {$submission->display_title}. Buka detail naskah untuk membaca keputusan editor."
        );
    }

    /** Author mengirim revisi: ke Section Editor naskah. Isi revisi dibaca di detail naskah. */
    public function revisionSubmitted(Submission $submission): void
    {
        $this->notifyEditor(
            $submission,
            'revision_submitted',
            'Revisi masuk',
            "Author mengirim revisi {$submission->display_id}: {$submission->display_title}. Periksa revisi tersebut."
        );
    }

    /** Keputusan revisi dari EIC: ke author, dengan tenggat bila ada. */
    public function revisionRequested(Submission $submission, string $decision, ?Carbon $dueDate): void
    {
        $level = $decision === 'major_revision' ? 'revisi major' : 'revisi minor';
        $due   = $dueDate !== null ? ' Tenggat '.$dueDate->translatedFormat('j M Y').'.' : '';

        $this->notify(
            $submission->author,
            $submission,
            'revision_requested',
            "Naskah Anda memerlukan {$level}",
            "{$submission->display_id}: {$submission->display_title}.{$due} Buka detail naskah untuk membaca keputusan editor."
        );
    }

    /** SE mengirim rekomendasi: ke semua EIC aktif jurnal. Isi rekomendasi dibaca di detail naskah. */
    public function recommendationSent(Submission $submission, User $sectionEditor): void
    {
        foreach ($this->activeEics($submission) as $eic) {
            $this->notify(
                $eic,
                $submission,
                'recommendation_sent',
                'Rekomendasi masuk',
                "{$sectionEditor->name} mengirim rekomendasi {$submission->display_id}: {$submission->display_title}. Naskah menunggu keputusan Anda."
            );
        }
    }

    /** Copy Editor ditugaskan: ke Copy Editor. Catatan dan berkas dibaca di halaman tugasnya. */
    public function copyEditorAssigned(Submission $submission, User $copyeditor, ?Carbon $dueDate): void
    {
        $due = $dueDate !== null ? ' Tenggat '.$dueDate->translatedFormat('j M Y').'.' : '';

        $this->notify(
            $copyeditor,
            $submission,
            'copyedit_assigned',
            'Anda ditugaskan sebagai Copy Editor',
            "{$submission->display_id}: {$submission->display_title}.{$due}"
        );
    }

    /** Hasil copyediting dikirim: ke author, untuk diperiksa. Catatan dan berkas dibaca di detail naskah. */
    public function copyeditSent(Submission $submission): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'copyedit_sent',
            'Hasil copyediting siap diperiksa',
            "{$submission->display_id}: {$submission->display_title}. Periksa hasil sunting dan setujui atau minta perbaikan."
        );
    }

    /** Author menjawab hasil sunting: ke Copy Editor dan Section Editor. Catatan dibaca di halaman tugas. */
    public function copyeditAuthorResponded(Submission $submission, User $copyeditor, string $response): void
    {
        $text = $response === 'approved' ? 'menyetujui hasil sunting' : 'meminta perbaikan hasil sunting';

        $this->notify(
            $copyeditor,
            $submission,
            'copyedit_author_responded',
            'Author menjawab hasil sunting',
            "Author {$text} {$submission->display_id}: {$submission->display_title}."
        );

        $this->notifyEditor(
            $submission,
            'copyedit_author_responded',
            'Author menjawab hasil sunting',
            "Author {$text} {$submission->display_id}: {$submission->display_title}."
        );
    }

    /** Copy Editor diganti: ke Copy Editor sebelumnya, yang tidak lagi bertugas pada naskah ini. */
    public function copyEditorReplaced(Submission $submission, User $previous): void
    {
        $this->notify(
            $previous,
            $submission,
            'copyedit_assigned',
            'Penugasan copyediting dialihkan',
            "{$submission->display_id}: {$submission->display_title} kini ditangani Copy Editor lain. Anda tidak perlu mengerjakannya."
        );
    }

    /** Copy Editor mengirim perbaikan: ke Section Editor naskah dan ke author. Berkas dibaca di tab Copyediting dan detail naskah. */
    public function copyeditRevisionSent(Submission $submission): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'copyedit_revision_sent',
            'Perbaikan hasil sunting dikirim',
            "{$submission->display_id}: {$submission->display_title}. Copy Editor mengirim perbaikan sesuai permintaan Anda."
        );

        $this->notifyEditor(
            $submission,
            'copyedit_revision_sent',
            'Perbaikan hasil sunting masuk',
            "Copy Editor mengirim perbaikan {$submission->display_id}: {$submission->display_title}. Periksa lalu tutup copyediting."
        );
    }

    /** Copyediting selesai: naskah masuk production. Ke author dan Copy Editor. */
    public function copyeditCompleted(Submission $submission, User $copyeditor): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'copyedit_completed',
            'Copyediting naskah Anda selesai',
            "{$submission->display_id}: {$submission->display_title} masuk tahap produksi."
        );

        $this->notify(
            $copyeditor,
            $submission,
            'copyedit_completed',
            'Copyediting ditutup',
            "Section Editor menutup copyediting {$submission->display_id}: {$submission->display_title}. Terima kasih."
        );
    }

    /** Galley final dikirim: ke author, untuk diperiksa. Catatan dan berkas dibaca di detail naskah. */
    public function proofSent(Submission $submission): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'proof_sent',
            'Galley artikel Anda siap diperiksa',
            "{$submission->display_id}: {$submission->display_title}. Periksa berkas final yang akan terbit, lalu setujui atau minta perbaikan."
        );
    }

    /** Author menjawab pemeriksaan galley: ke Section Editor naskah. Catatan dibaca di tab Produksi. */
    public function proofResponded(Submission $submission, string $response): void
    {
        $text = $response === 'approved' ? 'menyetujui galley' : 'meminta perbaikan galley';

        $this->notifyEditor(
            $submission,
            'proof_responded',
            'Author menjawab pemeriksaan galley',
            "Author {$text} {$submission->display_id}: {$submission->display_title}."
        );
    }

    /** Edisi dijadwalkan: ke author artikel. */
    public function articleScheduled(Submission $submission, Issue $issue): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'article_scheduled',
            'Artikel Anda dijadwalkan terbit',
            "{$submission->display_id}: {$submission->display_title} dijadwalkan terbit di {$issue->label()} pada ".Wita::date($issue->published_at).'.'
        );
    }

    /** Penerbitan otomatis edisi terjadwal gagal: ke semua EIC aktif jurnal, dengan alasannya. */
    public function issuePublishFailed(Issue $issue, string $reason): void
    {
        $eics = User::query()
            ->where('is_active', true)
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $issue->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', 'eic')))
            ->get();

        foreach ($eics as $eic) {
            UserNotification::create([
                'user_id'    => $eic->id,
                'journal_id' => $issue->journal_id,
                'type'       => 'issue_publish_failed',
                'title'      => 'Edisi terjadwal gagal terbit otomatis',
                'message'    => "{$issue->label()} belum terbit pada jadwalnya. {$reason} Perbaiki lalu terbitkan manual, atau biarkan terbit otomatis pada pemeriksaan berikutnya.",
            ]);
        }
    }

    /** Draft terbengkalai akan dihapus: ke author, dengan sisa hari sebelum dihapus. */
    public function draftExpiring(Submission $draft, int $daysLeft): void
    {
        $this->notify(
            $draft->author,
            $draft,
            'draft_expiring',
            'Draft naskah Anda akan dihapus',
            "{$draft->display_id}: {$draft->display_title} sudah lama tidak disentuh dan akan dihapus beserta berkasnya dalam {$daysLeft} hari. Buka dan lanjutkan draft ini agar tidak dihapus."
        );
    }

    /** Edisi terbit: ke author artikel. */
    public function articlePublished(Submission $submission, Issue $issue): void
    {
        $this->notify(
            $submission->author,
            $submission,
            'published',
            'Artikel Anda terbit',
            "{$submission->display_id}: {$submission->display_title} telah terbit di {$issue->label()}."
        );
    }

    /**
     * Naskah dihentikan: ke author (dengan alasan), serta Section Editor dan Copy Editor yang bertugas
     * (selain pelaku).
     */
    public function submissionTerminated(Submission $submission, User $actor, string $reason, ?Copyediting $copyediting): void
    {
        $message = "{$submission->display_id}: {$submission->display_title} dihentikan oleh editor. Alasan: {$reason}";

        $recipients = collect([$submission->author, $submission->activeSectionEditor()]);

        if ($copyediting !== null && $copyediting->status === Copyediting::STATUS_CANCELLED) {
            $recipients->push($copyediting->copyeditor);
        }

        $recipients->filter()->unique('id')->reject(fn (User $user) => $user->id === $actor->id)->each(
            fn (User $user) => $this->notify($user, $submission, 'submission_terminated', 'Naskah dihentikan', $message)
        );
    }

    private function notifyEditor(Submission $submission, string $type, string $title, string $message): void
    {
        $editor = $submission->activeSectionEditor();

        if ($editor !== null) {
            $this->notify($editor, $submission, $type, $title, $message);

            return;
        }

        // Tanpa Section Editor (kosong atau dicabut), EIC aktif yang menanganinya agar naskah tidak macet
        $this->activeEics($submission)
            ->reject(fn (User $eic) => $submission->isWrittenBy($eic))
            ->each(fn (User $eic) => $this->notify($eic, $submission, $type, $title, $message));
    }

    /**
     * @return Collection<int, User>
     */
    private function activeEics(Submission $submission): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $submission->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', 'eic')))
            ->get();
    }

    private function notify(User $user, Submission $submission, string $type, string $title, string $message): void
    {
        UserNotification::create([
            'user_id'       => $user->id,
            'submission_id' => $submission->id,
            'type'          => $type,
            'title'         => $title,
            'message'       => $message,
        ]);
    }
}
