<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Satu-satunya pintu query untuk halaman publik. Aturan tampil: naskah `published`, edisinya `published`,
 * dan jurnalnya `active`. Draf, terjadwal, ditarik, jurnal arsip, dan jurnal lain tidak pernah lolos.
 */
class PublicCatalog
{
    /** Naskah yang boleh tampil publik, dengan relasi untuk daftar artikel. */
    public function articles(?Journal $journal = null): Builder
    {
        return Submission::query()
            ->where('status', SubmissionStatus::Published)
            ->whereHas('journal', fn (Builder $q) => $q->active())
            ->whereHas('issueArticle.issue', fn (Builder $q) => $q->where('status', Issue::STATUS_PUBLISHED))
            ->when($journal, fn (Builder $q) => $q->where('journal_id', $journal->id))
            ->with(['journal', 'metadata', 'contributors', 'issueArticle.issue', 'publicGalleys']);
    }

    /** Satu artikel yang boleh tampil publik di jurnal ini, atau null (pemanggil menjawab 404). */
    public function findArticle(Journal $journal, int $submissionId): ?Submission
    {
        return $this->articles($journal)->whereKey($submissionId)->first();
    }

    /** Artikel terbit terbaru, dari satu jurnal atau semua jurnal aktif. */
    public function latestArticles(?Journal $journal = null, int $limit = 5): Collection
    {
        return $this->articles($journal)->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();
    }

    /** Edisi terbit sebuah jurnal, terbaru lebih dulu. */
    public function issues(Journal $journal): Builder
    {
        return Issue::query()
            ->where('journal_id', $journal->id)
            ->where('status', Issue::STATUS_PUBLISHED)
            ->orderByDesc('year')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function latestIssue(Journal $journal): ?Issue
    {
        return $this->issues($journal)->first();
    }

    /** Edisi yang bisa dilihat publik; selain itu 404 oleh pemanggil. */
    public function isVisible(Issue $issue, Journal $journal): bool
    {
        return $issue->journal_id === $journal->id
            && $issue->isPublished()
            && $journal->isActive();
    }

    /** Artikel sebuah edisi sesuai urutan dan halaman yang disusun editor. */
    public function issueArticles(Issue $issue): \Illuminate\Support\Collection
    {
        return IssueArticle::query()
            ->where('issue_id', $issue->id)
            ->whereHas('submission', fn (Builder $q) => $q->where('status', SubmissionStatus::Published))
            ->with(['submission.metadata', 'submission.contributors', 'submission.publicGalleys'])
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();
    }

    /** Jumlah artikel terbit per edisi, dipakai daftar arsip. */
    public function articleCounts(Collection|\Illuminate\Support\Collection $issues): array
    {
        return IssueArticle::query()
            ->whereIn('issue_id', $issues->pluck('id'))
            ->whereHas('submission', fn (Builder $q) => $q->where('status', SubmissionStatus::Published))
            ->selectRaw('issue_id, count(*) as total')
            ->groupBy('issue_id')
            ->pluck('total', 'issue_id')
            ->all();
    }
}
