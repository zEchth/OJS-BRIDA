<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Journal;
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
            ['label' => 'Total Jurnal',      'value' => DB::table('journals')->count()],
            ['label' => 'Pengguna Aktif',    'value' => DB::table('users')->where('is_active', true)->count()],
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
            ['label' => 'Permintaan Peran', 'value' => $pendingCount, 'tone' => $this->tone($pendingCount, 'warn')],
            ['label' => 'Naskah Aktif',     'value' => $this->journalSubmissions()->whereIn('status', SubmissionStatus::active())->count()],
            ['label' => 'Terlambat',        'value' => $late, 'tone' => $this->tone($late, 'bad')],
            ['label' => 'Pengguna Aktif',   'value' => DB::table('user_journal_roles')
                ->where('journal_id', $this->jid())->where('status', 'active')->distinct()->count('user_id')],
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
        $decision      = $this->journalSubmissions()->where('status', 'awaiting_decision')->count();

        $stats = [
            ['label' => 'Menunggu Screening',   'value' => $screening, 'href' => route('journal.editorial.screening', $journal)],
            ['label' => 'Screening Terlambat',  'value' => $lateScreening, 'tone' => $this->tone($lateScreening, 'bad'), 'href' => route('journal.editorial.screening', [$journal, 'terlambat' => 1])],
            ['label' => 'Dalam Review',         'value' => $inReview, 'href' => route('journal.editorial.submissions.index', [$journal, 'status' => SubmissionStatus::InReview->value])],
            ['label' => 'Menunggu Keputusan',   'value' => $decision],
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
    // Section Editor
    // -----------------------------------------------------------------
    private function sectionEditor(): array
    {
        $mine = fn () => $this->journalSubmissions()->where('section_editor_id', $this->user->id);

        $needReviewer = $mine()->where('status', 'in_review')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('review_rounds as rr')
                    ->join('reviews as rv', 'rv.review_round_id', '=', 'rr.id')
                    ->whereColumn('rr.submission_id', 'submissions.id')
                    ->whereIn('rv.status', ['invited', 'accepted', 'completed']);
            })
            ->count();

        $needEvaluation = $mine()->where('status', 'in_review')
            ->where('current_stage', 'editor_evaluation')
            ->count();

        $late = $this->late($mine());

        $stats = [
            ['label' => 'Naskah Saya',    'value' => $mine()->whereIn('status', SubmissionStatus::active())->count()],
            ['label' => 'Perlu Reviewer', 'value' => $needReviewer, 'tone' => $this->tone($needReviewer, 'warn')],
            ['label' => 'Perlu Evaluasi', 'value' => $needEvaluation, 'tone' => $this->tone($needEvaluation, 'warn')],
            ['label' => 'Terlambat',      'value' => $late, 'tone' => $this->tone($late, 'bad')],
        ];

        $queue = DB::table('submissions as s')
            ->where('s.journal_id', $this->jid())
            ->where('s.section_editor_id', $this->user->id)
            ->whereIn('s.status', SubmissionStatus::active())
            ->orderByRaw('s.due_at IS NULL, s.due_at ASC')
            ->limit(10)
            ->get(['s.id', 's.title', 's.status', 's.current_stage', 's.due_at']);

        return compact('stats', 'queue');
    }

    // -----------------------------------------------------------------
    // Reviewer (tidak menampilkan nama penulis: double-blind)
    // -----------------------------------------------------------------
    private function reviewer(): array
    {
        $reviews = fn () => DB::table('reviews as rv')
            ->join('review_rounds as rr', 'rr.id', '=', 'rv.review_round_id')
            ->join('submissions as s', 's.id', '=', 'rr.submission_id')
            ->where('rv.reviewer_id', $this->user->id)
            ->where('s.journal_id', $this->jid());

        $nearDue = $reviews()->where('rv.status', 'accepted')
            ->whereBetween('rv.deadline', [now(), now()->addDays(3)])
            ->count();

        $stats = [
            ['label' => 'Undangan Menunggu',  'value' => $reviews()->where('rv.status', 'invited')->count()],
            ['label' => 'Review Berjalan',    'value' => $reviews()->where('rv.status', 'accepted')->count()],
            ['label' => 'Selesai',            'value' => $reviews()->where('rv.status', 'completed')->count()],
            ['label' => 'Mendekati Tenggat',  'value' => $nearDue, 'tone' => $this->tone($nearDue, 'warn')],
        ];

        $rows = $reviews()
            ->whereIn('rv.status', ['invited', 'accepted'])
            ->orderByRaw('COALESCE(rv.deadline, rv.response_due_at) IS NULL, COALESCE(rv.deadline, rv.response_due_at) ASC')
            ->limit(10)
            ->get(['rv.id', 'rv.status', 'rv.response_due_at', 'rv.deadline', 's.id as submission_id', 's.title']);

        return compact('stats', 'rows');
    }

    // -----------------------------------------------------------------
    // Copy Editor
    // -----------------------------------------------------------------
    private function copyEditor(): array
    {
        $jobs = fn () => DB::table('copyediting as c')
            ->join('submissions as s', 's.id', '=', 'c.submission_id')
            ->where('c.copyeditor_id', $this->user->id)
            ->where('s.journal_id', $this->jid());

        $late = $jobs()->where('c.status', '!=', 'completed')->where('c.due_date', '<', now())->count();

        $stats = [
            ['label' => 'Ditugaskan', 'value' => $jobs()->where('c.status', 'assigned')->count()],
            ['label' => 'Dikerjakan', 'value' => $jobs()->where('c.status', 'in_progress')->count()],
            ['label' => 'Selesai',    'value' => $jobs()->where('c.status', 'completed')->count()],
            ['label' => 'Terlambat',  'value' => $late, 'tone' => $this->tone($late, 'bad')],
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
                'tone' => $this->tone($mine()->where('status', 'revision_required')->count(), 'warn')],
            ['label' => 'Terbit',        'value' => $mine()->where('status', 'published')->count()],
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
