<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Editorial\IssueRequest;
use App\Models\Issue;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Menu Edisi untuk EIC: daftar, buat, ubah, dan arsipkan edisi jurnal URL. */
class IssueController extends Controller
{
    public const STATUSES = [
        Issue::STATUS_DRAFT     => 'Draf',
        Issue::STATUS_SCHEDULED => 'Terjadwal',
        Issue::STATUS_PUBLISHED => 'Terbit',
        Issue::STATUS_ARCHIVED  => 'Diarsipkan',
    ];

    public function index(Request $request, Journal $journal): View
    {
        Gate::authorize('viewAny', [Issue::class, $journal]);

        $search = trim((string) $request->query('q'));
        $status = array_key_exists((string) $request->query('status'), self::STATUSES) ? (string) $request->query('status') : null;

        $issues = $journal->issues()
            ->reorder()
            ->withCount('articles')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('volume', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('number', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('title', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            // Tanpa filter, edisi yang diarsipkan disembunyikan
            ->when($status === null, fn ($query) => $query->where('status', '!=', Issue::STATUS_ARCHIVED))
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.issues.index', [
            'journal'  => $journal,
            'issues'   => $issues,
            'search'   => $search,
            'status'   => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(Journal $journal): View
    {
        Gate::authorize('create', [Issue::class, $journal]);

        return view('editorial.issues.form', ['journal' => $journal, 'issue' => new Issue(['year' => now()->year])]);
    }

    public function store(IssueRequest $request, Journal $journal): RedirectResponse
    {
        $issue = $journal->issues()->create($request->validated() + ['status' => Issue::STATUS_DRAFT]);

        return redirect()->route('journal.editorial.issues.index', $journal)->with('status', "{$issue->label()} dibuat sebagai draf.");
    }

    public function edit(Journal $journal, Issue $issue): View
    {
        Gate::authorize('update', $issue);

        return view('editorial.issues.form', ['journal' => $journal, 'issue' => $issue]);
    }

    public function update(IssueRequest $request, Journal $journal, Issue $issue): RedirectResponse
    {
        $issue->update($request->validated());

        return redirect()->route('journal.editorial.issues.index', $journal)->with('status', "{$issue->label()} diperbarui.");
    }

    public function restore(Journal $journal, Issue $issue): RedirectResponse
    {
        Gate::authorize('restore', $issue);

        $issue->update(['status' => Issue::STATUS_DRAFT]);

        return redirect()->route('journal.editorial.issues.index', $journal)->with('status', "{$issue->label()} dipulihkan sebagai draf.");
    }

    public function archive(Journal $journal, Issue $issue): RedirectResponse
    {
        Gate::authorize('archive', $issue);

        $issue->update(['status' => Issue::STATUS_ARCHIVED]);

        return redirect()->route('journal.editorial.issues.index', $journal)->with('status', "{$issue->label()} diarsipkan.");
    }
}
