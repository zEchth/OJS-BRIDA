<?php

namespace App\Http\Controllers\CopyEditor;

use App\Http\Controllers\Controller;
use App\Http\Requests\CopyEditor\UploadCopyeditFileRequest;
use App\Models\Copyediting;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Services\CopyeditingBlockedException;
use App\Services\CopyeditManager;
use App\Support\CopyEditorStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Tugas copyediting untuk Copy Editor: daftar tugas, unggah hasil sunting, dan kirim ke author. */
class TaskController extends Controller
{
    /** Filter daftar; sama dengan definisi kartu di dasbor Copy Editor. */
    public const FILTERS = [
        'assigned'    => 'Baru ditugaskan',
        'in_progress' => 'Dikerjakan',
        'completed'   => 'Selesai',
        'terlambat'   => 'Terlambat',
    ];

    public function index(Request $request, Journal $journal): View
    {
        $search = trim((string) $request->query('q'));
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? (string) $request->query('filter') : null;

        $tasks = Copyediting::query()
            ->where('copyeditor_id', $request->user()->id)
            ->whereHas('submission', fn ($query) => $query->where('journal_id', $journal->id)
                ->whereIn('status', array_map(fn ($status) => $status->value, Copyediting::taskVisibleStatuses()))
                ->when($search !== '', fn ($inner) => $inner->matchingSearch($search)))
            ->when($filter === null, fn ($query) => $query->where('status', '!=', Copyediting::STATUS_COMPLETED))
            ->when(in_array($filter, ['assigned', 'in_progress', 'completed'], true), fn ($query) => $query->where('status', $filter))
            ->when($filter === 'terlambat', fn ($query) => $query->where('status', '!=', Copyediting::STATUS_COMPLETED)->where('due_date', '<', now()))
            ->with('submission:id,title,prefix,journal_id,author_id', 'submission.author:id,name')
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('copyeditor.index', [
            'journal' => $journal,
            'tasks'   => $tasks,
            'search'  => $search,
            'filter'  => $filter,
            'filters' => self::FILTERS,
            'stats'   => CopyEditorStats::for($request->user(), $journal),
        ]);
    }

    public function show(Journal $journal, Submission $submission): View
    {
        Gate::authorize('viewAsCopyEditor', $submission);

        $submission->load(['section:id,name', 'manuscriptType:id,name', 'copyediting.assigner:id,name']);

        return view('copyeditor.show', [
            'journal'     => $journal,
            'submission'  => $submission,
            'copyediting' => $submission->copyediting,
            'manuscript'  => $submission->finalManuscript(),
            'phase'       => $submission->copyediting->phase(),
            'files'       => $submission->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->orderBy('id')->get(),
            'canEdit'     => request()->user()->can('editCopyedit', $submission),
            'maxFiles'    => SubmissionFile::COPYEDIT_MAX_COUNT,
        ]);
    }

    public function storeFile(UploadCopyeditFileRequest $request, Journal $journal, Submission $submission, CopyeditManager $manager): RedirectResponse
    {
        try {
            $manager->addFile($submission, $request->user(), $request->file('file'));
        } catch (CopyeditingBlockedException $e) {
            return $this->back($journal, $submission)->withErrors([$e->field ?? 'copyedit' => $e->getMessage()]);
        }

        return $this->back($journal, $submission)->with('status', 'Berkas hasil sunting disimpan.');
    }

    public function destroyFile(Request $request, Journal $journal, Submission $submission, SubmissionFile $file, CopyeditManager $manager): RedirectResponse
    {
        Gate::authorize('editCopyedit', $submission);

        try {
            $manager->removeFile($submission, $request->user(), $file);
        } catch (CopyeditingBlockedException $e) {
            return $this->back($journal, $submission)->withErrors([$e->field ?? 'copyedit' => $e->getMessage()]);
        }

        return $this->back($journal, $submission)->with('status', 'Berkas dihapus.');
    }

    public function send(Request $request, Journal $journal, Submission $submission, CopyeditManager $manager): RedirectResponse
    {
        Gate::authorize('editCopyedit', $submission);

        $data = $request->validate(
            ['copyeditor_notes' => ['nullable', 'string', 'max:5000']],
            ['copyeditor_notes.max' => 'Catatan untuk author maksimal 5000 karakter.'],
            ['copyeditor_notes' => 'catatan untuk author']
        );

        try {
            $manager->sendToAuthor($submission, $request->user(), $data['copyeditor_notes'] ?? null);
        } catch (CopyeditingBlockedException $e) {
            return $this->back($journal, $submission)->withInput()->withErrors([$e->field ?? 'copyedit' => $e->getMessage()]);
        }

        return $this->back($journal, $submission)->with('status', 'Hasil sunting dikirim ke author.');
    }

    /** Mengirim perbaikan ke Section Editor (sekali), setelah author meminta perbaikan. */
    public function sendRevision(Request $request, Journal $journal, Submission $submission, CopyeditManager $manager): RedirectResponse
    {
        Gate::authorize('editCopyedit', $submission);

        try {
            $manager->sendRevision($submission, $request->user());
        } catch (CopyeditingBlockedException $e) {
            return $this->back($journal, $submission)->withErrors([$e->field ?? 'copyedit' => $e->getMessage()]);
        }

        return $this->back($journal, $submission)->with('status', 'Perbaikan dikirim ke Section Editor.');
    }

    /** Naskah final yang disunting atau hasil sunting milik naskah ini; berkas lain tidak pernah disajikan. */
    public function download(Journal $journal, Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadFileAsCopyEditor', $submission);

        $isFinal = $submission->finalManuscript()?->is($file) ?? false;
        $isOwn   = $file->file_stage === SubmissionFile::STAGE_COPYEDIT;

        abort_unless($isFinal || $isOwn, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }

    private function back(Journal $journal, Submission $submission): RedirectResponse
    {
        return redirect()->route('journal.copyediting.show', [$journal, $submission]);
    }
}
