<?php

// JournalController.php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\JournalRequest;
use App\Models\Journal;
use App\Models\JournalAccreditation;
use App\Models\Role;
use App\Models\UserJournalRole;
use App\Services\JournalAccreditationRecorder;
use App\Services\JournalProvisioner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JournalController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $journals               = $this->filtered($request)->paginate(self::PER_PAGE)->withQueryString();
        $published              = $this->publishedCounts($journals->pluck('id'));
        [$staff, $memberCounts] = $this->staffLookups($journals->pluck('id'));
        $roleOptions            = Role::where('scope', 'journal')->orderBy('id')->pluck('name', 'slug')->all();

        $stats = [
            ['label' => 'Total Jurnal',     'value' => Journal::count()],
            ['label' => 'Pengguna Aktif',   'value' => DB::table('users')->where('is_active', true)->count(), 'href' => route('admin.users.index', ['status' => 'active'])],
            ['label' => 'Submisi Tertunda', 'value' => DB::table('submissions')->whereIn('status', SubmissionStatus::pipeline())->count()],
            ['label' => 'Artikel Terbit',   'value' => DB::table('submissions')->where('status', 'published')->count()],
        ];

        // Opsi filter: peringkat yang sedang berlaku di setidaknya satu jurnal, mis. [2 => 'SINTA 2']
        $accreditations = JournalAccreditation::current()
            ->distinct()->orderBy('rank')->pluck('rank')
            ->mapWithKeys(fn (int $rank) => [$rank => 'SINTA '.$rank]);

        return view('admin.journals.index', compact('journals', 'staff', 'memberCounts', 'roleOptions', 'published', 'stats', 'accreditations'));
    }

    public function create(): View
    {
        $journal = new Journal([
            'allow_author_self_register' => true,
            'accepting_submissions'      => true,
            'copyright_holder'           => Journal::COPYRIGHT_AUTHOR,
            'status'                     => Journal::STATUS_PENDING,
            'is_featured'                => false,
        ]);

        return view('admin.journals.create', compact('journal'));
    }

    public function store(JournalRequest $request, JournalProvisioner $provisioner, JournalAccreditationRecorder $accreditation): RedirectResponse
    {
        $journal = Journal::create($request->journalAttributes());
        $accreditation->record($journal, $request->accreditationAttributes());

        $provisioner->provision($journal);

        $journalsBefore = Journal::where('name', '<', $journal->name)
            ->orWhere(fn (Builder $query) => $query->where('name', $journal->name)->where('id', '<', $journal->id))
            ->count();
        $page = intdiv($journalsBefore, self::PER_PAGE) + 1;

        return redirect()
            ->route('admin.journals.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', 'Jurnal berhasil dibuat. Tetapkan Admin Jurnal dan Editor in Chief lewat menu Staf jurnal.')
            ->with('staff_panel', $journal->id);
    }

    public function show(Journal $journal): View
    {
        $journal->load('latestAccreditation');

        return view('admin.journals.show', compact('journal'));
    }

    public function update(JournalRequest $request, Journal $journal, JournalAccreditationRecorder $accreditation): RedirectResponse
    {
        $blocker = $this->archiveBlocker($journal, $request->validated('status'));

        if ($blocker) {
            return back()->withInput()->withErrors(['status' => $blocker]);
        }

        $journal->update($request->journalAttributes());
        $accreditation->record($journal, $request->accreditationAttributes());

        // Alamat (slug) bisa berubah, jadi tujuan redirect dibuat dari data terbaru
        return redirect()
            ->route('admin.journals.show', $journal)
            ->with('status', 'Jurnal berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Journal::STATUS_ACTIVE, Journal::STATUS_PENDING, Journal::STATUS_ARCHIVED])],
        ]);

        $blocker = $this->archiveBlocker($journal, $data['status']);

        if ($blocker) {
            // Aksi ini dipanggil dari menu daftar jurnal yang tidak punya tempat error per isian; layout menampilkan kunci general
            return back()->withErrors(['general' => $blocker]);
        }

        $journal->update($data);

        return back()->with('status', 'Status jurnal diperbarui.');
    }

    // -----------------------------------------------------------------
    // Pendukung
    // -----------------------------------------------------------------

    private function filtered(Request $request): Builder
    {
        $query = Journal::query()->with(['currentAccreditation', 'latestAccreditation']);

        if ($request->filled('q')) {
            $like = '%'.addcslashes(trim((string) $request->query('q')), '%_\\').'%';

            $query->where(function (Builder $where) use ($like) {
                $where->where('name', 'like', $like)
                    ->orWhere('abbreviation', 'like', $like)
                    ->orWhere('issn', 'like', $like)
                    ->orWhere('eissn', 'like', $like)
                    ->orWhere('publisher', 'like', $like)
                    ->orWhereExists(function (QueryBuilder $sub) use ($like) {
                        $this->staffExists($sub, ['eic', 'journal_admin'])->where('u.name', 'like', $like);
                    });
            });
        }

        if (in_array($request->query('status'), ['active', 'pending_config', 'archived'], true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('accreditation')) {
            $query->whereHas('accreditations', fn (Builder $q) => $q->current()->where('rank', (int) $request->query('accreditation')));
        }

        if (in_array($request->query('accreditation_status'), ['expiring', 'expired', 'incomplete'], true)) {
            $query->whereIn('id', JournalAccreditation::latestPerJournal()->withStatus($request->query('accreditation_status'))->select('journal_id'));
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->query('staff') === 'no_eic') {
            $query->whereNotExists(fn (QueryBuilder $sub) => $this->staffExists($sub, ['eic']));
        } elseif ($request->query('staff') === 'no_manager') {
            $query->whereNotExists(fn (QueryBuilder $sub) => $this->staffExists($sub, ['journal_admin']));
        }

        return $query->orderBy('name')->orderBy('id');
    }

    /** Alasan perubahan status ditolak, hanya bila jurnal baru akan diarsipkan. */
    private function archiveBlocker(Journal $journal, string $newStatus): ?string
    {
        if ($newStatus !== Journal::STATUS_ARCHIVED || $journal->status === Journal::STATUS_ARCHIVED) {
            return null;
        }

        return $journal->archiveBlocker();
    }

    /** Subquery: jurnal punya staf aktif dengan salah satu peran. */
    private function staffExists(QueryBuilder $sub, array $slugs): QueryBuilder
    {
        return $sub->select(DB::raw(1))
            ->from('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->join('users as u', 'u.id', '=', 'ujr.user_id')
            ->whereColumn('ujr.journal_id', 'journals.id')
            ->whereIn('r.slug', $slugs)
            ->where('ujr.status', 'active');
    }

    /** @return Collection<int, int> jumlah artikel terbit per jurnal */
    private function publishedCounts(Collection $ids): Collection
    {
        return DB::table('submissions')
            ->where('status', 'published')
            ->whereIn('journal_id', $ids)
            ->groupBy('journal_id')
            ->selectRaw('journal_id, count(*) as total')
            ->pluck('total', 'journal_id');
    }

    /**
     * Staf untuk panel samping daftar jurnal: semua status, agar permintaan menunggu dan peran nonaktif tetap bisa dikelola.
     *
     * @return array{0: Collection, 1: Collection} [penugasan staf per jurnal, jumlah Reviewer dan Author aktif per jurnal]
     */
    private function staffLookups(Collection $ids): array
    {
        $staff = UserJournalRole::with(['user', 'role'])
            ->whereIn('journal_id', $ids)
            ->whereHas('role', fn ($q) => $q->whereIn('slug', ['journal_admin', 'eic', 'section_editor', 'copy_editor']))
            ->orderBy('role_id')
            ->get()
            ->groupBy('journal_id');

        $memberCounts = DB::table('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->whereIn('ujr.journal_id', $ids)
            ->where('ujr.status', 'active')
            ->whereIn('r.slug', ['reviewer', 'author'])
            ->groupBy('ujr.journal_id', 'r.slug')
            ->selectRaw('ujr.journal_id, r.slug, count(*) as total')
            ->get()
            ->groupBy('journal_id')
            ->map(fn (Collection $rows) => $rows->pluck('total', 'slug'));

        return [$staff, $memberCounts];
    }
}
