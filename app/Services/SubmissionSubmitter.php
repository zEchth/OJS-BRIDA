<?php

namespace App\Services;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Kesiapan dan pengiriman naskah (langkah 4 dan 5 wizard).
 *
 * Seluruh pemeriksaan dilakukan di server, termasuk yang sudah dicegah UI, karena langkah wizard
 * bisa dilewati lewat URL dan data bisa berubah sejak langkah itu disimpan (jurnal dinonaktifkan,
 * peran dicabut, seksi dinonaktifkan).
 */
class SubmissionSubmitter
{
    public const MIN_KEYWORDS = 3;

    public const MAX_KEYWORDS = 8;

    /**
     * Hal yang masih menghalangi pengiriman. Kosong = siap dikirim.
     * Tiap butir memuat pesan dan nama route langkah wizard tempat memperbaikinya.
     *
     * @return list<array{message: string, step: string}>
     */
    public function blockers(Submission $submission): array
    {
        $blockers = [];
        $add      = function (string $message, string $step) use (&$blockers): void {
            $blockers[] = ['message' => $message, 'step' => $step];
        };

        $journal = $submission->journal;

        if (! $journal->isActive()) {
            $add('Jurnal tujuan sedang tidak aktif dan belum menerima naskah.', 'wizard.edit');
        }

        if (! Journal::openToAuthor($submission->author)->whereKey($journal->id)->exists()) {
            $add('Anda tidak lagi terdaftar sebagai Author aktif di jurnal ini.', 'wizard.edit');
        }

        if (! $journal->sections()->whereKey($submission->section_id)->where('is_active', true)->exists()) {
            $add('Seksi yang dipilih sudah tidak aktif. Pilih seksi lain.', 'wizard.edit');
        }

        if (! $journal->manuscriptTypes()->whereKey($submission->manuscript_type_id)->where('is_active', true)->exists()) {
            $add('Jenis naskah yang dipilih sudah tidak aktif. Pilih jenis lain.', 'wizard.edit');
        }

        if ($submission->requirements_agreed_at === null) {
            $add('Persyaratan pengiriman belum disetujui.', 'wizard.requirements');
        }

        if (! $submission->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->exists()) {
            $add('Berkas naskah utama belum diunggah.', 'wizard.upload');
        }

        if (trim($submission->title) === '') {
            $add('Judul naskah belum diisi.', 'wizard.metadata');
        }

        if (trim((string) $submission->abstract) === '') {
            $add('Abstrak belum diisi.', 'wizard.metadata');
        }

        $keywords = count($submission->keywords ?? []);
        if ($keywords < self::MIN_KEYWORDS || $keywords > self::MAX_KEYWORDS) {
            $add('Kata kunci harus '.self::MIN_KEYWORDS.' sampai '.self::MAX_KEYWORDS.' butir (saat ini '.$keywords.').', 'wizard.metadata');
        }

        $contributors = $submission->contributors()->get();
        if ($contributors->isEmpty()) {
            $add('Daftar penulis masih kosong.', 'wizard.metadata');
        } elseif ($contributors->where('is_corresponding', true)->count() !== 1) {
            $add('Tandai tepat satu penulis korespondensi.', 'wizard.metadata');
        }

        return $blockers;
    }

    /**
     * Mengirim draft. Seluruh perubahan terjadi dalam satu transaksi dengan baris naskah terkunci,
     * sehingga dua permintaan serentak tidak bisa membuat transisi atau log ganda.
     *
     * @return bool false bila naskah sudah bukan draft (sudah dikirim oleh permintaan lain)
     *
     * @throws SubmissionNotReadyException bila masih ada hal yang menghalangi
     */
    public function submit(Submission $submission, User $actor): bool
    {
        return DB::transaction(function () use ($submission, $actor): bool {
            $locked = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(SubmissionStatus::Submitted)) {
                return false;
            }

            $blockers = $this->blockers($locked);
            if ($blockers !== []) {
                throw new SubmissionNotReadyException($blockers);
            }

            $now = now();

            $locked->update([
                'status'           => SubmissionStatus::Submitted,
                'current_stage'    => DeadlineStage::Screening->value,
                'stage_entered_at' => $now,
                'due_at'           => $this->screeningDueAt($locked->journal_id, $now),
                'submitted_at'     => $now,
            ]);

            SubmissionLog::create([
                'submission_id' => $locked->id,
                'user_id'       => $actor->id,
                'action'        => 'submitted',
                'from_status'   => SubmissionStatus::Draft->value,
                'to_status'     => SubmissionStatus::Submitted->value,
            ]);

            return true;
        });
    }

    /**
     * Tenggat tahap Screening. Baris tenggat tidak ada: durasi bawaan. Ada tetapi nonaktif: jurnal
     * sengaja tidak memantau tahap ini, jadi tidak ada tenggat (NULL, tidak pernah terlambat).
     * Konfigurasi tenggat tidak pernah memblokir pengiriman.
     */
    private function screeningDueAt(int $journalId, Carbon $from): ?Carbon
    {
        $deadline = DB::table('journal_stage_deadlines')
            ->where('journal_id', $journalId)
            ->where('stage', DeadlineStage::Screening->value)
            ->first();

        if ($deadline === null) {
            return $from->copy()->addDays(DeadlineStage::Screening->defaultDays());
        }

        return $deadline->is_active ? $from->copy()->addDays((int) $deadline->duration_days) : null;
    }
}
