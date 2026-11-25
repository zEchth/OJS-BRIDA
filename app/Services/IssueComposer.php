<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Support\ListOrder;
use Illuminate\Support\Facades\DB;

/**
 * Penyusunan isi edisi oleh EIC: memasukkan artikel yang siap dijadwalkan, mengeluarkan, mengatur urutan,
 * dan mengisi halaman. Setiap aksi berjalan dalam satu transaksi dengan baris edisi terkunci. Hanya edisi
 * draf atau terjadwal yang bisa disusun, dan EIC tidak boleh menyusun naskah yang ia tulis sendiri.
 */
class IssueComposer
{
    public function __construct(private readonly DoiGenerator $dois) {}

    /**
     * Memasukkan artikel ke edisi di urutan terakhir. Bila edisi sudah terjadwal, artikel ikut terjadwal.
     *
     * @throws IssueBlockedException
     */
    public function add(Issue $issue, User $eic, int $submissionId): IssueArticle
    {
        return DB::transaction(function () use ($issue, $eic, $submissionId): IssueArticle {
            $locked = $this->lock($issue, $eic);

            $submission = Submission::query()
                ->where('journal_id', $locked->journal_id)
                ->readyToSchedule()
                ->whereKey($submissionId)
                ->lockForUpdate()
                ->first();

            if ($submission === null) {
                $taken = IssueArticle::where('submission_id', $submissionId)->exists();

                throw new IssueBlockedException($taken
                    ? 'Artikel ini sudah masuk ke sebuah edisi.'
                    : 'Artikel ini belum siap dijadwalkan atau bukan milik jurnal ini.', 'submission_id');
            }

            $this->guardAuthor($submission, $eic, 'submission_id');

            $article = $locked->articles()->create([
                'submission_id' => $submission->id,
                'sequence'      => ((int) $locked->articles()->max('sequence')) + 1,
            ]);

            $from = null;
            if ($locked->status === Issue::STATUS_SCHEDULED) {
                $from = $submission->status;
                $submission->update(['status' => SubmissionStatus::Scheduled]);
            }

            // Jurnal dengan prefix DOI memberi DOI otomatis begitu artikel masuk edisi (tidak menimpa DOI yang sudah ada)
            $this->dois->ensure($submission);

            $this->log($submission, $eic, 'issue_article_added', $locked, $from);

            return $article;
        });
    }

    /**
     * Mengeluarkan artikel dari edisi dan merapikan urutan. Artikel yang sudah terjadwal kembali ke production.
     *
     * @throws IssueBlockedException
     */
    public function remove(Issue $issue, User $eic, IssueArticle $article): void
    {
        DB::transaction(function () use ($issue, $eic, $article): void {
            $locked  = $this->lock($issue, $eic);
            $current = $locked->articles()->whereKey($article->id)->first();

            if ($current === null) {
                throw new IssueBlockedException('Artikel ini tidak ada di edisi ini.');
            }

            $submission = Submission::whereKey($current->submission_id)->lockForUpdate()->firstOrFail();
            $this->guardAuthor($submission, $eic);

            $current->delete();
            $this->renumber($locked);

            $from = null;
            if ($submission->status === SubmissionStatus::Scheduled) {
                $from = $submission->status;
                $submission->update(['status' => SubmissionStatus::InProduction]);
            }

            $this->log($submission, $eic, 'issue_article_removed', $locked, $from);
        });
    }

    /**
     * Memindahkan artikel satu langkah ('up'/'down') atau ke posisi tertentu (int, 1 = teratas); urutan disusun ulang 1..n.
     *
     * @param  'up'|'down'|int  $target
     *
     * @throws IssueBlockedException
     */
    public function move(Issue $issue, User $eic, IssueArticle $article, int|string $target): void
    {
        DB::transaction(function () use ($issue, $eic, $article, $target): void {
            $locked = $this->lock($issue, $eic);
            $this->renumber($locked);

            $articles = $locked->articles()->get()->values();
            $index    = $articles->search(fn (IssueArticle $item) => $item->id === $article->id);

            if ($index === false) {
                throw new IssueBlockedException('Artikel ini tidak ada di edisi ini.');
            }

            $this->guardAuthor(Submission::findOrFail($articles[$index]->submission_id), $eic);

            $ids = ListOrder::move($articles->pluck('id')->all(), $article->id, $target);
            if ($ids === null) {
                return;
            }

            foreach ($ids as $position => $id) {
                $articles->firstWhere('id', $id)->update(['sequence' => $position + 1]);
            }
        });
    }

    /**
     * Menyimpan halaman awal dan akhir beberapa artikel sekaligus. Artikel yang ditulis EIC dilewati.
     *
     * @param  array<int|string, array{start?: ?string, end?: ?string}>  $pages  Kunci: id artikel dalam edisi.
     *
     * @throws IssueBlockedException
     */
    public function updatePages(Issue $issue, User $eic, array $pages): void
    {
        DB::transaction(function () use ($issue, $eic, $pages): void {
            $locked = $this->lock($issue, $eic);

            foreach ($locked->articles()->with('submission')->get() as $article) {
                if (! isset($pages[$article->id]) || $article->submission->isWrittenBy($eic)) {
                    continue;
                }

                $start = filled($pages[$article->id]['start'] ?? null) ? trim($pages[$article->id]['start']) : null;
                $end   = filled($pages[$article->id]['end'] ?? null) ? trim($pages[$article->id]['end']) : null;

                if ($start !== null && $end !== null && ctype_digit($start) && ctype_digit($end) && (int) $end < (int) $start) {
                    throw new IssueBlockedException("Halaman akhir tidak boleh lebih kecil dari halaman awal ({$article->submission->display_id}).", 'pages');
                }

                $article->update(['page_start' => $start, 'page_end' => $end]);
            }
        });
    }

    /**
     * Mengunci edisi dan memeriksa ulang penjaga di dalam transaksi: EIC aktif di jurnal edisi dan edisi
     * masih bisa disusun.
     *
     * @throws IssueBlockedException
     */
    private function lock(Issue $issue, User $eic): Issue
    {
        $locked = Issue::whereKey($issue->id)->lockForUpdate()->firstOrFail();

        if (! ($eic->fresh()?->hasRole(RoleSlug::Eic, $locked->journal) ?? false)) {
            throw new IssueBlockedException('Anda bukan EIC jurnal ini.');
        }

        if (! $locked->isEditable()) {
            throw new IssueBlockedException('Edisi ini sudah terbit atau diarsipkan sehingga tidak dapat disusun.');
        }

        return $locked;
    }

    /**
     * @throws IssueBlockedException
     */
    private function guardAuthor(Submission $submission, User $eic, ?string $field = null): void
    {
        if ($submission->isWrittenBy($eic)) {
            throw new IssueBlockedException('Anda penulis naskah ini sehingga tidak dapat mengaturnya di edisi. EIC lain harus melakukannya.', $field);
        }
    }

    /** Merapikan urutan menjadi 1..n tanpa celah. */
    private function renumber(Issue $issue): void
    {
        foreach ($issue->articles()->get()->values() as $index => $article) {
            if ($article->sequence !== $index + 1) {
                $article->update(['sequence' => $index + 1]);
            }
        }
    }

    private function log(Submission $submission, User $eic, string $action, Issue $issue, ?SubmissionStatus $from): void
    {
        SubmissionLog::create([
            'submission_id' => $submission->id,
            'user_id'       => $eic->id,
            'action'        => $action,
            'description'   => $issue->label(),
            'from_status'   => $from?->value,
            'to_status'     => $from !== null ? $submission->fresh()->status->value : null,
            'meta'          => ['issue_id' => $issue->id],
        ]);
    }
}
