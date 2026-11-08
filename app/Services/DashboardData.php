<?php

namespace App\Services;

use App\Models\Copyediting;
use App\Models\Review;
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
            'reviewer'    => ['dashboard.reviewer', $this->reviewer()],
            'copy_editor' => ['dashboard.copy-editor', $this->copyEditor()],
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

    private function tone(int $count, string $tone): ?string
    {
        return $count > 0 ? $tone : null;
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
}
