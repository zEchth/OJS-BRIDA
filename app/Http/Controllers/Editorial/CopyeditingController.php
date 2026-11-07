<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Services\CopyeditingAssigner;
use App\Services\CopyeditingBlockedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Copyediting di sisi editorial: EIC melihat seluruh jurnal, Section Editor hanya naskah yang ditugaskan kepadanya. */
class CopyeditingController extends Controller
{
    public function index(Request $request, Journal $journal): View
    {
        $user   = $request->user();
        $search = trim((string) $request->query('q'));
        $isEic  = $user->hasRole(RoleSlug::Eic, $journal);

        $submissions = $journal->submissions()
            ->reorder()
            ->where('status', SubmissionStatus::InCopyediting->value)
            ->when(! $isEic, fn ($query) => $query->assignedToEditor($user))
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->with(['author:id,name', 'section:id,name', 'sectionEditor:id,name', 'copyediting.copyeditor:id,name'])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.copyediting-index', [
            'journal'     => $journal,
            'submissions' => $submissions,
            'search'      => $search,
        ]);
    }

    public function show(Request $request, Journal $journal, Submission $submission, CopyeditingAssigner $assigner): View
    {
        Gate::authorize('viewCopyediting', $submission);

        $submission->load(['author:id,name', 'section:id,name', 'manuscriptType:id,name', 'sectionEditor:id,name', 'copyediting.copyeditor:id,name,email', 'copyediting.assigner:id,name']);

        $canAssign = $request->user()->can('assignCopyEditor', $submission);
        $locked    = $assigner->isLocked($submission);

        return view('editorial.copyediting-show', [
            'journal'     => $journal,
            'submission'  => $submission,
            'copyediting' => $submission->copyediting,
            'canAssign'   => $canAssign && ! $locked,
            'locked'      => $locked,
            'copyEditors' => $canAssign && ! $locked
                ? $assigner->candidates($submission)->get(['users.id', 'users.name', 'users.email'])->mapWithKeys(fn ($user) => [$user->id => "{$user->name} ({$user->email})"])->all()
                : [],
            'history' => $submission->logs()->where('action', 'like', 'copyedit\_%')->with('user:id,name')->get(),
            'actions' => SubmissionLog::EDITORIAL_LABELS,
        ]);
    }

    public function assign(Request $request, Journal $journal, Submission $submission, CopyeditingAssigner $assigner): RedirectResponse
    {
        Gate::authorize('assignCopyEditor', $submission);

        $data = $request->validate(
            [
                'copyeditor_id' => ['required', 'integer'],
                'due_date'      => ['nullable', 'date', 'after:today'],
                'notes'         => ['nullable', 'string', 'max:2000'],
            ],
            [
                'copyeditor_id.required' => 'Pilih Copy Editor.',
                'due_date.date'          => 'Tenggat bukan tanggal yang valid.',
                'due_date.after'         => 'Tenggat harus setelah hari ini.',
                'notes.max'              => 'Catatan maksimal 2000 karakter.',
            ],
            ['copyeditor_id' => 'Copy Editor']
        );

        try {
            $assigner->assign(
                $submission,
                $request->user(),
                (int) $data['copyeditor_id'],
                filled($data['due_date'] ?? null) ? Carbon::parse($data['due_date'])->endOfDay() : null,
                $data['notes'] ?? null
            );
        } catch (CopyeditingBlockedException $e) {
            return redirect()
                ->route('journal.editorial.copyediting.show', [$journal, $submission])
                ->withInput()
                ->withErrors([$e->field ?? 'general' => $e->getMessage()]);
        }

        return redirect()
            ->route('journal.editorial.copyediting.show', [$journal, $submission])
            ->with('status', 'Copy Editor ditugaskan.');
    }
}
