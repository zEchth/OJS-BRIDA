<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Editorial\IssueRequest;
use App\Models\Issue;
use App\Models\IssueArticle;
use App\Models\Journal;
use App\Services\CrossrefDepositor;
use App\Services\IssueBlockedException;
use App\Services\IssueComposer;
use App\Services\IssuePublisher;
use App\Support\Wita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

    /** Susunan edisi: artikel di dalamnya (urutan, halaman) dan artikel siap dijadwalkan yang bisa dimasukkan. */
    public function show(Request $request, Journal $journal, Issue $issue): View
    {
        Gate::authorize('view', $issue);

        $user     = $request->user();
        $articles = $issue->articles()->with(['submission.author:id,name', 'submission.section:id,name'])->get();

        return view('editorial.issues.show', [
            'journal'    => $journal,
            'issue'      => $issue,
            'articles'   => $articles,
            'canCompose' => $user->can('compose', $issue),
            'conflicts'  => $articles->filter(fn ($article) => $article->submission->isWrittenBy($user))->pluck('id')->all(),
            'candidates' => $user->can('compose', $issue)
                ? $journal->submissions()->reorder()->readyToSchedule()
                    ->where('author_id', '!=', $user->id)
                    ->whereDoesntHave('contributors', fn ($contributors) => $contributors->where('user_id', $user->id))
                    ->with(['author:id,name', 'section:id,name'])
                    ->orderBy('id')
                    ->get()
                : collect(),
        ]);
    }

    /** Menjadwalkan edisi draf pada tanggal tertentu (waktu WITA). */
    public function schedule(Request $request, Journal $journal, Issue $issue, IssuePublisher $publisher): RedirectResponse
    {
        Gate::authorize('schedule', $issue);

        $today = Carbon::now(Wita::TIMEZONE)->toDateString();
        $data  = $request->validate(
            ['scheduled_for' => ['required', 'date', 'after_or_equal:'.$today]],
            [
                'scheduled_for.required'       => 'Pilih tanggal terbit.',
                'scheduled_for.date'           => 'Tanggal terbit bukan tanggal yang valid.',
                'scheduled_for.after_or_equal' => 'Tanggal terbit tidak boleh sebelum hari ini.',
            ],
            ['scheduled_for' => 'tanggal terbit']
        );

        try {
            $publisher->schedule($issue, $request->user(), Carbon::parse($data['scheduled_for'], Wita::TIMEZONE)->startOfDay()->utc());
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withInput()->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $issue)->with('status', "{$issue->label()} dijadwalkan terbit.");
    }

    /** Menerbitkan edisi sekarang. */
    public function publish(Request $request, Journal $journal, Issue $issue, IssuePublisher $publisher, CrossrefDepositor $crossref): RedirectResponse
    {
        Gate::authorize('publish', $issue);

        try {
            $publisher->publish($issue, $request->user());
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        $response = $this->backToShow($journal, $issue)->with('status', "{$issue->label()} diterbitkan.");

        if (! $crossref->isConfigured($journal)) {
            $response->with('warning', 'Prefix atau kredensial Crossref jurnal belum lengkap, sehingga DOI tidak didaftarkan.');
        }

        return $response;
    }

    public function unschedule(Request $request, Journal $journal, Issue $issue, IssuePublisher $publisher): RedirectResponse
    {
        Gate::authorize('unschedule', $issue);

        try {
            $publisher->unschedule($issue, $request->user());
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $issue)->with('status', 'Jadwal terbit dibatalkan. Edisi kembali menjadi draf.');
    }

    public function addArticle(Request $request, Journal $journal, Issue $issue, IssueComposer $composer): RedirectResponse
    {
        Gate::authorize('compose', $issue);

        $data = $request->validate(['submission_id' => ['required', 'integer']], ['submission_id.required' => 'Pilih artikel yang akan dimasukkan.']);

        try {
            $composer->add($issue, $request->user(), (int) $data['submission_id']);
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $issue)->with('status', 'Artikel dimasukkan ke edisi.');
    }

    public function removeArticle(Request $request, Journal $journal, Issue $issue, IssueArticle $article, IssueComposer $composer): RedirectResponse
    {
        Gate::authorize('compose', $issue);

        try {
            $composer->remove($issue, $request->user(), $article);
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $issue)->with('status', 'Artikel dikeluarkan dari edisi.');
    }

    public function moveArticle(Request $request, Journal $journal, Issue $issue, IssueArticle $article, IssueComposer $composer): RedirectResponse
    {
        Gate::authorize('compose', $issue);

        $data = $request->validate(['direction' => ['required', 'in:up,down']]);

        try {
            $composer->move($issue, $request->user(), $article, $data['direction']);
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $issue);
    }

    public function updatePages(Request $request, Journal $journal, Issue $issue, IssueComposer $composer): RedirectResponse
    {
        Gate::authorize('compose', $issue);

        $data = $request->validate(
            [
                'pages'         => ['nullable', 'array'],
                'pages.*.start' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
                'pages.*.end'   => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            ],
            [
                'pages.*.start.regex' => 'Halaman awal hanya boleh berisi huruf dan angka.',
                'pages.*.end.regex'   => 'Halaman akhir hanya boleh berisi huruf dan angka.',
                'pages.*.start.max'   => 'Halaman awal maksimal 20 karakter.',
                'pages.*.end.max'     => 'Halaman akhir maksimal 20 karakter.',
            ]
        );

        try {
            $composer->updatePages($issue, $request->user(), $data['pages'] ?? []);
        } catch (IssueBlockedException $e) {
            return $this->backToShow($journal, $issue)->withInput()->withErrors([$e->field ?? 'issue' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $issue)->with('status', 'Halaman disimpan.');
    }

    private function backToShow(Journal $journal, Issue $issue): RedirectResponse
    {
        return redirect()->route('journal.editorial.issues.show', [$journal, $issue]);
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
