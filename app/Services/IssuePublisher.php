<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Support\ProductionPanel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penjadwalan dan penerbitan edisi oleh EIC. Edisi dan semua artikelnya berubah status dalam satu
 * transaksi dengan baris edisi dan artikel terkunci, sehingga dua klik atau dua tab tidak menerbitkan dua kali.
 * Penerbitan otomatis pada tanggal terjadwal dijalankan scheduler lewat publishDue() atas nama Sistem
 * (tanpa pelaku); tombol terbit manual EIC tetap ada.
 * Pendaftaran DOI ke Crossref diantrekan setelah transaksi berhasil dan tidak pernah menggagalkan penerbitan.
 */
class IssuePublisher
{
    public function __construct(
        private readonly SubmissionNotifier $notifier,
        private readonly CrossrefDepositor $crossref,
    ) {}

    /**
     * Menjadwalkan edisi draf pada tanggal tertentu; artikel di dalamnya ikut terjadwal.
     *
     * @throws IssueBlockedException
     */
    public function schedule(Issue $issue, User $eic, Carbon $at): Issue
    {
        return DB::transaction(function () use ($issue, $eic, $at): Issue {
            [$locked, $articles] = $this->lockForRelease($issue, $eic, [Issue::STATUS_DRAFT], 'Edisi ini tidak berstatus draf sehingga tidak dapat dijadwalkan.');

            $locked->update(['status' => Issue::STATUS_SCHEDULED, 'published_at' => $at, 'auto_publish_error' => null]);

            foreach ($articles as $submission) {
                $this->move($submission, $eic, SubmissionStatus::Scheduled, 'scheduled', $locked);
                $this->notifier->articleScheduled($submission, $locked);
            }

            return $locked;
        });
    }

    /**
     * Menerbitkan edisi draf atau terjadwal sekarang; artikel di dalamnya ikut terbit.
     *
     * @throws IssueBlockedException
     */
    public function publish(Issue $issue, ?User $eic): Issue
    {
        return DB::transaction(function () use ($issue, $eic): Issue {
            [$locked, $articles] = $this->lockForRelease($issue, $eic, [Issue::STATUS_DRAFT, Issue::STATUS_SCHEDULED], 'Edisi ini sudah terbit atau diarsipkan.');

            $now = now();
            $locked->update(['status' => Issue::STATUS_PUBLISHED, 'published_at' => $now, 'auto_publish_error' => null]);

            foreach ($articles as $submission) {
                $this->move($submission, $eic, SubmissionStatus::Published, 'published', $locked, [
                    'published_at'  => $now,
                    'current_stage' => null,
                    'due_at'        => null,
                ]);
                $this->notifier->articlePublished($submission, $locked);
                $this->crossref->queue($submission);
            }

            return $locked;
        });
    }

    /**
     * Menerbitkan semua edisi terjadwal yang tanggalnya sudah tiba, atas nama Sistem. Edisi yang gagal
     * memenuhi syarat dibiarkan terjadwal; EIC diberi tahu sekali untuk tiap alasan baru, dan edisi dicoba
     * lagi pada putaran berikutnya (sehingga terbit sendiri begitu masalahnya diperbaiki).
     *
     * @return array{published: int, failed: int}
     */
    public function publishDue(?Carbon $now = null): array
    {
        $now ??= now();

        $issues = Issue::query()
            ->where('status', Issue::STATUS_SCHEDULED)
            ->where('published_at', '<=', $now)
            ->whereHas('journal', fn ($journal) => $journal->where('status', Journal::STATUS_ACTIVE))
            ->orderBy('id')
            ->get();

        $result = ['published' => 0, 'failed' => 0];

        foreach ($issues as $issue) {
            try {
                $this->publish($issue, null);
                $result['published']++;
            } catch (IssueBlockedException $e) {
                $result['failed']++;
                $this->recordFailure($issue, $e->getMessage());
            }
        }

        return $result;
    }

    /** Menyimpan alasan gagal dan memberi tahu EIC hanya bila alasannya berbeda dari yang terakhir diberitahukan. */
    private function recordFailure(Issue $issue, string $reason): void
    {
        $reason = Str::limit($reason, 480);

        DB::transaction(function () use ($issue, $reason): void {
            $locked = Issue::whereKey($issue->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Issue::STATUS_SCHEDULED || $locked->auto_publish_error === $reason) {
                return;
            }

            $locked->update(['auto_publish_error' => $reason]);
            $this->notifier->issuePublishFailed($locked, $reason);
        });
    }

    /**
     * Membatalkan jadwal: edisi kembali ke draf dan artikelnya kembali ke production.
     *
     * @throws IssueBlockedException
     */
    public function unschedule(Issue $issue, User $eic): Issue
    {
        return DB::transaction(function () use ($issue, $eic): Issue {
            $locked = $this->lockIssue($issue, $eic);

            if ($locked->status !== Issue::STATUS_SCHEDULED) {
                throw new IssueBlockedException('Edisi ini tidak sedang terjadwal.');
            }

            $locked->update(['status' => Issue::STATUS_DRAFT, 'published_at' => null, 'auto_publish_error' => null]);

            foreach ($this->lockArticles($locked) as $submission) {
                if ($submission->status === SubmissionStatus::Scheduled) {
                    $this->move($submission, $eic, SubmissionStatus::InProduction, 'unscheduled', $locked);
                }
            }

            return $locked;
        });
    }

    /**
     * Mengunci edisi dan artikelnya lalu memeriksa semua syarat rilis: edisi berstatus yang diizinkan,
     * tidak kosong, tidak memuat naskah yang ditulis EIC ini, dan setiap artikel masih di production
     * dengan galley PDF, bahasa, dan lisensi terisi.
     *
     * @param  list<string>  $allowed
     * @return array{0: Issue, 1: Collection<int, Submission>}
     *
     * @throws IssueBlockedException
     */
    private function lockForRelease(Issue $issue, ?User $eic, array $allowed, string $wrongStatus): array
    {
        $locked = $this->lockIssue($issue, $eic);

        if (! in_array($locked->status, $allowed, true)) {
            throw new IssueBlockedException($wrongStatus);
        }

        $articles = $this->lockArticles($locked);

        if ($articles->isEmpty()) {
            throw new IssueBlockedException('Edisi ini masih kosong. Masukkan minimal satu artikel terlebih dahulu.');
        }

        foreach ($articles as $submission) {
            if ($eic !== null && $submission->isWrittenBy($eic)) {
                throw new IssueBlockedException("Edisi memuat naskah yang Anda tulis ({$submission->display_id}). EIC lain harus menjadwalkan atau menerbitkannya.");
            }

            if (! in_array($submission->status, [SubmissionStatus::InProduction, SubmissionStatus::Scheduled], true)) {
                throw new IssueBlockedException("Artikel {$submission->display_id} tidak lagi berada di tahap produksi. Keluarkan dari edisi terlebih dahulu.");
            }

            $readiness = ProductionPanel::readiness($submission);

            if (! $readiness['ready']) {
                $missing = collect($readiness['checks'])->reject(fn (array $check) => $check['ok'])->pluck('label')->implode(', ');

                throw new IssueBlockedException("Artikel {$submission->display_id} belum siap diterbitkan: {$missing}.");
            }
        }

        return [$locked, $articles];
    }

    /**
     * @throws IssueBlockedException
     */
    private function lockIssue(Issue $issue, ?User $eic): Issue
    {
        $locked = Issue::whereKey($issue->id)->lockForUpdate()->firstOrFail();

        if ($eic !== null && ! ($eic->fresh()?->hasRole(RoleSlug::Eic, $locked->journal) ?? false)) {
            throw new IssueBlockedException('Anda bukan EIC jurnal ini.');
        }

        return $locked;
    }

    /**
     * @return Collection<int, Submission>
     */
    private function lockArticles(Issue $issue): Collection
    {
        $ids = $issue->articles()->pluck('submission_id');

        return Submission::whereIn('id', $ids)->lockForUpdate()->get()
            ->sortBy(fn (Submission $submission) => $ids->search($submission->id))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function move(Submission $submission, ?User $eic, SubmissionStatus $to, string $action, Issue $issue, array $extra = []): void
    {
        $from = $submission->status;
        $submission->update(['status' => $to] + $extra);

        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $eic?->id,
            'action'        => $action,
            'description'   => $issue->label(),
            'from_status'   => $from->value,
            'to_status'     => $to->value,
            'meta'          => ['issue_id' => $issue->id],
        ]);
    }
}
