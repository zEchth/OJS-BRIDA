<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Satu-satunya pintu query untuk halaman publik. Aturan tampil: naskah `published`, edisinya `published`,
 * dan jurnalnya `active`. Draf, terjadwal, ditarik, jurnal arsip, dan jurnal lain tidak pernah lolos.
 */
class PublicCatalog
{
    /**
     * Jurnal aktif yang akreditasinya masih berlaku (kedaluwarsa tidak tampil), peringkat terbaik (SINTA 1) lebih dulu lalu menurut nama.
     *
     * @return Collection<int, Journal>
     */
    public function accreditedJournals(): Collection
    {
        return Journal::query()
            ->active()
            ->whereHas('accreditations', fn (Builder $query) => $query->current())
            ->with('currentAccreditation')
            ->get(['id', 'name', 'abbreviation', 'slug', 'issn', 'eissn'])
            ->sortBy([fn (Journal $a, Journal $b) => $a->currentAccreditation->rank <=> $b->currentAccreditation->rank, ['name', 'asc']])
            ->values();
    }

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

    /**
     * Artikel lain di jurnal yang sama dengan setidaknya satu kata kunci yang sama, terbaru lebih dulu.
     *
     * @param  list<string>  $keywords
     * @return Collection<int, Submission>
     */
    public function similarArticles(Submission $submission, array $keywords, int $limit = 6): Collection
    {
        $keywords = array_values(array_filter(array_map('trim', $keywords)));

        if ($keywords === []) {
            return new Collection;
        }

        return $this->articles($submission->journal)
            ->whereKeyNot($submission->id)
            ->whereHas('metadata', function (Builder $query) use ($keywords) {
                $query->where(function (Builder $any) use ($keywords) {
                    foreach ($keywords as $keyword) {
                        $any->orWhere('keywords', 'like', '%'.addcslashes($keyword, '%_\\').'%');
                    }
                });
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** Artikel terbit terbaru, dari satu jurnal atau semua jurnal aktif. */
    public function latestArticles(?Journal $journal = null, int $limit = 5): Collection
    {
        return $this->articles($journal)->orderByDesc('published_at')->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * Artikel terbit terbaru per jurnal. Jurnal tanpa artikel terbit dilewati; jurnal yang terbitan terakhirnya paling baru tampil lebih dulu.
     *
     * @param  Collection<int, Journal>  $journals
     * @return SupportCollection<int, array{journal: Journal, articles: Collection<int, Submission>}>
     */
    public function latestArticlesByJournal(Collection $journals, int $perJournal = 3): SupportCollection
    {
        return $journals->toBase()
            ->map(fn (Journal $journal) => ['journal' => $journal, 'articles' => $this->latestArticles($journal, $perJournal)])
            ->filter(fn (array $group) => $group['articles']->isNotEmpty())
            ->sortByDesc(fn (array $group) => $group['articles']->first()->published_at?->getTimestamp() ?? 0)
            ->values();
    }

    /**
     * Angka ringkas portal: jurnal aktif, artikel yang tampil publik, dan edisi terbit di jurnal aktif.
     *
     * @return array{journals: int, articles: int, issues: int}
     */
    public function stats(): array
    {
        return [
            'journals' => Journal::query()->active()->count(),
            'articles' => $this->articles()->count(),
            'issues'   => Issue::query()
                ->where('status', Issue::STATUS_PUBLISHED)
                ->whereHas('journal', fn (Builder $query) => $query->active())
                ->count(),
        ];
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
    public function issueArticles(Issue $issue): SupportCollection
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
    public function articleCounts(Collection|SupportCollection $issues): array
    {
        return IssueArticle::query()
            ->whereIn('issue_id', $issues->pluck('id'))
            ->whereHas('submission', fn (Builder $q) => $q->where('status', SubmissionStatus::Published))
            ->selectRaw('issue_id, count(*) as total')
            ->groupBy('issue_id')
            ->pluck('total', 'issue_id')
            ->all();
    }

    /**
     * Pencarian artikel terbit: judul, abstrak, dan kata kunci. Urutan "relevan" menaruh judul yang cocok lebih dulu.
     */
    public function searchArticles(string $term, ?Journal $journal = null, ?int $year = null, string $sort = 'relevan'): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $this->articles($journal)
            ->where(function (Builder $where) use ($like) {
                $where->where('title', 'like', $like)
                    ->orWhere('abstract', 'like', $like)
                    ->orWhereRaw('CAST(submissions.keywords AS CHAR) like ?', [$like])
                    ->orWhereHas('metadata', fn (Builder $meta) => $meta->where('keywords', 'like', $like));
            })
            ->when($year, fn (Builder $q) => $q->whereYear('published_at', $year))
            ->when(
                $sort === 'terbaru',
                fn (Builder $q) => $q->orderByDesc('published_at'),
                fn (Builder $q) => $q->orderByRaw('(title like ?) desc', [$like])->orderByDesc('published_at')
            )
            ->orderByDesc('id');
    }

    /** Artikel terbit yang salah satu penulisnya cocok dengan nama yang dicari; "relevan" menaruh nama yang persis sama lebih dulu. */
    public function searchByAuthor(string $term, ?Journal $journal = null, string $sort = 'relevan'): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $this->articles($journal)
            ->whereHas('contributors', fn (Builder $q) => $q->where('author_name', 'like', $like))
            ->when(
                $sort !== 'terbaru',
                fn (Builder $q) => $q->orderByRaw('exists (select 1 from submission_authors sa where sa.submission_id = submissions.id and sa.author_name = ?) desc', [$term])
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * Penulis yang namanya cocok, dengan jumlah artikel terbit mereka (nama sama dihitung satu orang).
     *
     * @return SupportCollection<int, object{name: string, affiliation: ?string, total: int}>
     */
    public function matchingAuthors(string $term, ?Journal $journal = null, int $limit = 5): SupportCollection
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return SubmissionAuthor::query()
            ->whereIn('submission_id', $this->articles($journal)->select('submissions.id'))
            ->where('author_name', 'like', $like)
            ->selectRaw('min(author_name) as name, max(affiliation) as affiliation, count(distinct submission_id) as total')
            ->groupByRaw('lower(author_name)')
            ->orderByDesc('total')
            ->orderByRaw('min(author_name)')
            ->limit($limit)
            ->get();
    }

    /**
     * Tahun terbit yang punya artikel tayang, terbaru lebih dulu (pilihan filter).
     *
     * @return list<int>
     */
    public function publishedYears(?Journal $journal = null): array
    {
        return $this->articles($journal)->reorder()->without(['journal', 'metadata', 'contributors', 'issueArticle.issue', 'publicGalleys'])
            ->selectRaw('distinct year(published_at) as year')
            ->whereNotNull('published_at')
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();
    }
}
