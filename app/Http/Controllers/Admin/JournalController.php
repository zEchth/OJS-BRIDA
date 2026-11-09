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
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $journals            = $this->filtered($request)->paginate(10)->withQueryString();
        [$staff, $published] = $this->lookups($journals->pluck('id'));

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

        return view('admin.journals.index', compact('journals', 'staff', 'published', 'stats', 'accreditations'));
    }

    public function export(Request $request): StreamedResponse
    {
        $journals            = $this->filtered($request)->get();
        [$staff, $published] = $this->lookups($journals->pluck('id'));

        $statusLabels = ['active' => 'Aktif', 'pending_config' => 'Pending config', 'archived' => 'Archived'];

        return response()->streamDownload(function () use ($journals, $staff, $published, $statusLabels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            fputcsv($out, ['Nama', 'Singkatan', 'Alamat', 'p-ISSN', 'e-ISSN', 'Akreditasi', 'Penerbit',
                'Status', 'Editor in Chief', 'Journal Manager', 'Artikel terbit'], ',', '"', '');

            foreach ($journals as $journal) {
                $people = $staff->get($journal->id, collect());

                $row = [
                    $journal->name,
                    $journal->abbreviation,
                    $journal->slug,
                    $journal->issn,
                    $journal->eissn,
                    $journal->accreditation,
                    $journal->publisher,
                    $statusLabels[$journal->status] ?? $journal->status,
                    $people->where('slug', 'eic')->pluck('name')->join(', '),
                    $people->where('slug', 'journal_admin')->pluck('name')->join(', '),
                    $published->get($journal->id, 0),
                ];

                fputcsv($out, array_map(fn ($v) => $this->safeCell($v), $row), ',', '"', '');
            }

            fclose($out);
        }, 'jurnal-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [
                'action' => ['required', Rule::in(['activate', 'archive'])],
                'ids'    => ['required', 'array', 'min:1'],
                'ids.*'  => ['integer', Rule::exists('journals', 'id')],
            ],
            [],
            ['ids' => 'jurnal terpilih']
        );

        if ($data['action'] === 'activate') {
            $count = Journal::whereIn('id', $data['ids'])->update(['status' => Journal::STATUS_ACTIVE]);

            return back()->with('status', "{$count} jurnal diaktifkan.");
        }

        // Jurnal yang lolos tetap diarsipkan; yang masih punya naskah berjalan dilaporkan.
        $blockers = Journal::whereIn('id', $data['ids'])
            ->where('status', '!=', Journal::STATUS_ARCHIVED)
            ->get()
            ->mapWithKeys(fn (Journal $journal) => [$journal->id => $journal->archiveBlocker()])
            ->filter();

        $count = Journal::whereIn('id', $data['ids'])
            ->whereNotIn('id', $blockers->keys())
            ->update(['status' => Journal::STATUS_ARCHIVED]);

        $response = back()->with('status', "{$count} jurnal diarsipkan.");

        return $blockers->isEmpty()
            ? $response
            : $response->withErrors(['general' => 'Tidak diarsipkan: '.$blockers->join(' ')]);
    }

    public function create(): View
    {
        $journal = new Journal([
            'allow_author_self_register' => true,
            'access_policy'              => 'open_access',
            'review_type'                => 'double_blind',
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

        return redirect()
            ->route('admin.journals.edit', $journal)
            ->with('status', 'Jurnal berhasil dibuat. Tetapkan Admin Jurnal dan Editor in Chief di panel Staf jurnal di bawah.');
    }

    public function edit(Journal $journal): View
    {
        $staff = UserJournalRole::with(['user', 'role'])
            ->where('journal_id', $journal->id)
            ->whereHas('role', fn ($q) => $q->whereIn('slug', ['journal_admin', 'eic', 'section_editor', 'copy_editor']))
            ->orderBy('role_id')
            ->get();

        $memberCounts = DB::table('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->where('ujr.journal_id', $journal->id)
            ->where('ujr.status', 'active')
            ->whereIn('r.slug', ['reviewer', 'author'])
            ->groupBy('r.slug')
            ->selectRaw('r.slug, count(*) as total')
            ->pluck('total', 'slug');

        $roleOptions = Role::where('scope', 'journal')->orderBy('id')->pluck('name', 'slug')->all();

        return view('admin.journals.edit', compact('journal', 'staff', 'memberCounts', 'roleOptions'));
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
            ->route('admin.journals.edit', $journal)
            ->with('status', 'Jurnal berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Journal::STATUS_ACTIVE, Journal::STATUS_PENDING, Journal::STATUS_ARCHIVED])],
        ]);

        $blocker = $this->archiveBlocker($journal, $data['status']);

        if ($blocker) {
            return back()->withErrors(['status' => $blocker]);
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

        return $query->orderBy('name');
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

    /** @return array{0: Collection, 1: Collection} [staf per jurnal, jumlah artikel terbit per jurnal] */
    private function lookups(Collection $ids): array
    {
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

        return [$staff, $published];
    }

    /** Mencegah formula injection saat CSV dibuka di Excel. */
    private function safeCell(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }
}
