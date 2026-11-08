<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserJournalRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class DashboardData
{
    public function __construct(
        private readonly User $user,
        private readonly UserJournalRole $assignment,
    ) {}

    /** @return array{0: string, 1: array<string, mixed>} [nama view, data] */
    public function build(): array
    {
        return match ($this->assignment->role->slug) {
            'system_admin'   => ['dashboard.system-admin', $this->systemAdmin()],
            'journal_admin'  => ['dashboard.journal-admin', $this->journalAdmin()],
            'eic'            => ['dashboard.eic', $this->eic()],
            'section_editor' => ['dashboard.section-editor', $this->sectionEditor()],
            'reviewer'       => ['dashboard.reviewer', $this->reviewer()],
            'copy_editor'    => ['dashboard.copy-editor', $this->copyEditor()],
            'author'         => ['dashboard.author', $this->author()],
        };
    }

    private function jid(): int
    {
        return (int) $this->assignment->journal_id;
    }

    /** Builder baru untuk naskah pada jurnal aktif. */
    private function journalSubmissions(): Builder
    {
        return DB::table('submissions')->where('journal_id', $this->jid());
    }

    private function late(Builder $query): int
    {
        return $query
            ->whereIn('status', SubmissionStatus::active())
            ->where('due_at', '<', now())
            ->count();
    }

    private function tone(int $count, string $tone): ?string
    {
        return $count > 0 ? $tone : null;
    }

    // -----------------------------------------------------------------
    // Admin Sistem (global)
    // -----------------------------------------------------------------
    private function systemAdmin(): array
    {
        $stats = [
            ['label' => 'Total Jurnal',      'value' => DB::table('journals')->count(), 'href' => route('admin.journals.index')],
            ['label' => 'Pengguna Aktif',    'value' => DB::table('users')->where('is_active', true)->count(), 'href' => route('admin.users.index', ['status' => 'active'])],
            ['label' => 'Submisi Tertunda',  'value' => DB::table('submissions')->whereIn('status', SubmissionStatus::pipeline())->count()],
            ['label' => 'Artikel Terbit',    'value' => DB::table('submissions')->where('status', 'published')->count()],
        ];

        $journals = Journal::orderBy('name')->limit(8)->get();
        $ids      = $journals->pluck('id');

        $staff = DB::table('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->join('users as u', 'u.id', '=', 'ujr.user_id')
            ->whereIn('r.slug', ['eic', 'journal_admin'])
            ->where('ujr.status', 'active')
            ->whereIn('ujr.journal_id', $ids)
            ->get(['ujr.journal_id', 'r.slug', 'u.name'])
            ->groupBy('journal_id');

        $published = DB::table('submissions')
            ->where('status', 'published')
            ->whereIn('journal_id', $ids)
            ->groupBy('journal_id')
            ->selectRaw('journal_id, count(*) as total')
            ->pluck('total', 'journal_id');

        return [
            'stats'         => $stats,
            'journals'      => $journals,
            'staff'         => $staff,
            'published'     => $published,
            'totalJournals' => DB::table('journals')->count(),
        ];
    }

    // -----------------------------------------------------------------
    // Admin Jurnal
    // -----------------------------------------------------------------
    private function journalAdmin(): array
    {
        $pendingQuery = fn () => DB::table('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->join('users as u', 'u.id', '=', 'ujr.user_id')
            ->where('ujr.journal_id', $this->jid())
            ->where('ujr.status', 'pending');

        $pendingCount = $pendingQuery()->count();
        $late         = $this->late($this->journalSubmissions());

        $stats = [
            ['label' => 'Permintaan Peran', 'value' => $pendingCount, 'tone' => $this->tone($pendingCount, 'warn'), 'href' => route('journal.manage.members.index', [$this->assignment->journal, 'status' => 'pending'])],
            ['label' => 'Naskah Aktif',     'value' => $this->journalSubmissions()->whereIn('status', SubmissionStatus::active())->count()],
            ['label' => 'Terlambat',        'value' => $late, 'tone' => $this->tone($late, 'bad')],
            ['label' => 'Pengguna Aktif',   'value' => DB::table('user_journal_roles')
                ->where('journal_id', $this->jid())->where('status', 'active')->distinct()->count('user_id'),
                'href' => route('journal.manage.members.index', [$this->assignment->journal, 'status' => 'active'])],
        ];

        $pending = $pendingQuery()
            ->orderBy('ujr.assigned_at')
            ->limit(10)
            ->get(['u.name', 'u.email', 'r.name as role_name', 'ujr.assigned_at']);

        return compact('stats', 'pending');
    }

    // -----------------------------------------------------------------
    // EIC
    // -----------------------------------------------------------------
    private function eic(): array
    {
        $journal = $this->assignment->journal;

        // Definisi sama dengan antrean Screening: naskah berstatus submitted di jurnal ini
        $waiting = fn () => $this->journalSubmissions()->where('status', SubmissionStatus::Submitted->value);

        $screening     = $waiting()->count();
        $lateScreening = $waiting()->where('due_at', '<', now())->count();
        $inReview      = $this->journalSubmissions()->where('status', SubmissionStatus::InReview->value)->count();
        $decision      = Submission::query()->where('journal_id', $this->jid())->awaitingDecision()->count();

        // Definisi sama dengan daftar Copyediting EIC dan Edisi
        $copyediting = Submission::query()->where('journal_id', $this->jid())->inCopyeditingFor($this->user)->count();
        $production  = $this->journalSubmissions()->where('status', SubmissionStatus::InProduction->value)->count();
        $scheduled   = DB::table('issues')->where('journal_id', $this->jid())->where('status', 'scheduled')->count();
        $published   = $this->journalSubmissions()->where('status', SubmissionStatus::Published->value)->count();

        $stats = [
            ['label' => 'Menunggu Screening',   'value' => $screening, 'href' => route('journal.editorial.screening', $journal)],
            ['label' => 'Screening Terlambat',  'value' => $lateScreening, 'tone' => $this->tone($lateScreening, 'bad'), 'href' => route('journal.editorial.screening', [$journal, 'terlambat' => 1])],
            ['label' => 'Dalam Review',         'value' => $inReview, 'href' => route('journal.editorial.submissions.index', [$journal, 'status' => SubmissionStatus::InReview->value])],
            ['label' => 'Menunggu Keputusan',   'value' => $decision, 'tone' => $this->tone($decision, 'warn'), 'href' => route('journal.editorial.decisions', $journal)],
            ['label' => 'Copyediting',          'value' => $copyediting, 'href' => route('journal.editorial.copyediting.index', $journal)],
            ['label' => 'Production',           'value' => $production, 'href' => route('journal.editorial.submissions.index', [$journal, 'status' => SubmissionStatus::InProduction->value])],
            ['label' => 'Edisi Terjadwal',      'value' => $scheduled, 'href' => route('journal.editorial.issues.index', [$journal, 'status' => 'scheduled'])],
            ['label' => 'Artikel Terbit',       'value' => $published, 'href' => route('journal.editorial.submissions.index', [$journal, 'status' => SubmissionStatus::Published->value])],
        ];

        $queue = DB::table('submissions as s')
            ->join('users as a', 'a.id', '=', 's.author_id')
            ->where('s.journal_id', $this->jid())
            ->whereIn('s.status', ['submitted', 'awaiting_decision', 'revision_submitted'])
            ->orderByRaw('s.due_at IS NULL, s.due_at ASC')
            ->limit(10)
            ->get(['s.id', 's.title', 's.status', 's.current_stage', 's.due_at', 'a.name as author_name']);

        return compact('stats', 'queue', 'journal');
    }

    // -----------------------------------------------------------------
    // Section Editor: definisi kartu sama dengan filter daftar Naskah Saya
    // -----------------------------------------------------------------
    private function sectionEditor(): array
    {
        $journal = $this->assignment->journal;
        $mine    = fn () => Submission::query()->where('journal_id', $this->jid())->assignedToEditor($this->user);
        $list    = fn (string $filter) => route('journal.editorial.assigned.index', [$journal, 'filter' => $filter]);

        $needReviewer   = $mine()->needsReviewer()->count();
        $needEvaluation = $mine()->readyForEvaluation()->count();
        $revisionCheck  = $mine()->revisionAwaitingCheck()->count();
        $late           = $mine()->overdue()->count();

        $stats = [
            ['label' => 'Naskah Saya',    'value' => $mine()->active()->count(), 'href' => $list('aktif')],
            ['label' => 'Perlu Reviewer', 'value' => $needReviewer, 'tone' => $this->tone($needReviewer, 'warn'), 'href' => $list('perlu_reviewer')],
            ['label' => 'Perlu Evaluasi', 'value' => $needEvaluation, 'tone' => $this->tone($needEvaluation, 'warn'), 'href' => $list('siap_dievaluasi')],
            ['label' => 'Revisi Menunggu Diperiksa', 'value' => $revisionCheck, 'tone' => $this->tone($revisionCheck, 'warn'), 'href' => $list('revisi_diperiksa')],
            ['label' => 'Terlambat',      'value' => $late, 'tone' => $this->tone($late, 'bad'), 'href' => $list('terlambat')],
            ['label' => 'Copyediting',    'value' => $mine()->where('status', SubmissionStatus::InCopyediting->value)->count(), 'href' => route('journal.editorial.copyediting.index', $journal)],
            ['label' => 'Production',     'value' => $mine()->where('status', SubmissionStatus::InProduction->value)->count(), 'href' => $list('production')],
        ];

        $queue = $mine()->active()
            ->orderByRaw('due_at IS NULL')
            ->orderBy('due_at')
            ->limit(10)
            ->get(['id', 'journal_id', 'title', 'status', 'current_stage', 'due_at']);

        $readyIds = Submission::whereIn('id', $queue->pluck('id'))->readyForEvaluation()->pluck('id')->all();

        return compact('stats', 'queue', 'journal', 'readyIds');
    }

    // -----------------------------------------------------------------
    // Reviewer (tidak menampilkan nama penulis: double-blind).
    // Definisi kartu sama dengan halaman Undangan, Review Berjalan, dan Riwayat.
    // -----------------------------------------------------------------
    private function reviewer(): array
    {
        $journal = $this->assignment->journal;
        $live    = fn (string $status) => Review::query()->liveFor($this->user, $journal, $status);

        $completed = Review::query()
            ->where('reviewer_id', $this->user->id)
            ->where('status', Review::STATUS_COMPLETED)
            ->whereHas('round.submission', fn ($submission) => $submission->where('journal_id', $this->jid()))
            ->count();

        $nearDue = $live(Review::STATUS_ACCEPTED)->where('reviews.deadline', '<=', now()->addDays(3))->count();

        $stats = [
            ['label' => 'Undangan Menunggu', 'value' => $live(Review::STATUS_INVITED)->count(), 'href' => route('journal.review.invitations', $journal)],
            ['label' => 'Review Berjalan',   'value' => $live(Review::STATUS_ACCEPTED)->count(), 'href' => route('journal.review.active', $journal)],
            ['label' => 'Selesai',           'value' => $completed, 'href' => route('journal.review.history', $journal)],
            ['label' => 'Mendekati Tenggat', 'value' => $nearDue, 'tone' => $this->tone($nearDue, 'warn'), 'href' => route('journal.review.active', [$journal, 'mendekati' => 1])],
        ];

        $with = ['round.submission' => fn ($submission) => $submission->select('id', 'journal_id', 'title')];

        $rows = $live(Review::STATUS_INVITED)->with($with)->get()
            ->concat($live(Review::STATUS_ACCEPTED)->with($with)->get())
            ->sortBy(fn (Review $review) => $review->status === Review::STATUS_INVITED ? $review->response_due_at : $review->deadline)
            ->sortBy(fn (Review $review) => ($review->status === Review::STATUS_INVITED ? $review->response_due_at : $review->deadline) === null)
            ->take(10)
            ->values();

        return compact('stats', 'rows', 'journal');
    }

    // -----------------------------------------------------------------
    // Copy Editor
    // -----------------------------------------------------------------
    private function copyEditor(): array
    {
        $jobs = fn () => DB::table('copyediting as c')
            ->join('submissions as s', 's.id', '=', 'c.submission_id')
            ->where('c.copyeditor_id', $this->user->id)
            ->where('s.journal_id', $this->jid())
            ->whereIn('s.status', array_map(fn ($status) => $status->value, Copyediting::taskVisibleStatuses()));

        $late = $jobs()->where('c.status', '!=', 'completed')->where('c.due_date', '<', now())->count();

        $list = fn (string $filter) => route('journal.copyediting.index', [$this->assignment->journal, 'filter' => $filter]);

        $stats = [
            ['label' => 'Ditugaskan', 'value' => $jobs()->where('c.status', 'assigned')->count(), 'href' => $list('assigned')],
            ['label' => 'Dikerjakan', 'value' => $jobs()->where('c.status', 'in_progress')->count(), 'href' => $list('in_progress')],
            ['label' => 'Selesai',    'value' => $jobs()->where('c.status', 'completed')->count(), 'href' => $list('completed')],
            ['label' => 'Terlambat',  'value' => $late, 'tone' => $this->tone($late, 'bad'), 'href' => $list('terlambat')],
        ];

        $rows = $jobs()
            ->where('c.status', '!=', 'completed')
            ->orderByRaw('c.due_date IS NULL, c.due_date ASC')
            ->limit(10)
            ->get(['c.id', 'c.status', 'c.due_date', 's.id as submission_id', 's.title']);

        return compact('stats', 'rows');
    }

    // -----------------------------------------------------------------
    // Author (lintas jurnal)
    // -----------------------------------------------------------------
    private function author(): array
    {
        $mine = fn () => DB::table('submissions')->where('author_id', $this->user->id);

        $stats = [
            ['label' => 'Total Naskah',  'value' => $mine()->count()],
            ['label' => 'Dalam Review',  'value' => $mine()->whereIn('status', ['in_review', 'awaiting_decision'])->count()],
            ['label'   => 'Perlu Revisi',  'value' => $mine()->where('status', 'revision_required')->count(),
                'tone' => $this->tone($mine()->where('status', 'revision_required')->count(), 'warn'),
                'href' => route('submissions.index', ['status' => SubmissionStatus::RevisionRequired->value])],
            ['label' => 'Copyediting dan Produksi', 'value' => $mine()->whereIn('status', ['in_copyediting', 'in_production', 'scheduled'])->count()],
            ['label'   => 'Terbit',        'value' => $mine()->where('status', 'published')->count(),
                'href' => route('submissions.index', ['status' => SubmissionStatus::Published->value])],
        ];

        $rows = DB::table('submissions as s')
            ->join('journals as j', 'j.id', '=', 's.journal_id')
            ->where('s.author_id', $this->user->id)
            ->orderByDesc('s.updated_at')
            ->limit(8)
            ->get(['s.id', 's.title', 's.status', 's.updated_at', 'j.name as journal_name']);

        return compact('stats', 'rows');
    }
}
