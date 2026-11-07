<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Support\Countries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Naskah Saya untuk Section Editor: naskah yang ditugaskan kepadanya di jurnal URL. */
class AssignedSubmissionController extends Controller
{
    /** Tahap berkas yang bisa diunduh Section Editor pada fase ini. */
    private const FILE_STAGES = ['submission'];

    public function index(Request $request, Journal $journal): View
    {
        $user   = $request->user();
        $search = trim((string) $request->query('q'));

        $submissions = $journal->submissions()
            ->reorder()
            ->where('section_editor_id', $user->id)
            ->where('status', '!=', SubmissionStatus::Draft->value)
            ->where('author_id', '!=', $user->id)
            ->whereDoesntHave('contributors', fn ($query) => $query->where('user_id', $user->id))
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->with(['author:id,name', 'section:id,name'])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.assigned-index', [
            'journal'     => $journal,
            'submissions' => $submissions,
            'search'      => $search,
        ]);
    }

    public function show(Journal $journal, Submission $submission): View
    {
        Gate::authorize('viewAsSectionEditor', $submission);

        $submission->load(['section', 'manuscriptType', 'author', 'contributors']);

        return view('editorial.submission-show', [
            'journal'       => $journal,
            'submission'    => $submission,
            'files'         => $submission->files()->whereIn('file_stage', self::FILE_STAGES)->orderBy('file_type')->orderBy('id')->get(),
            'history'       => $submission->logs()->with('user:id,name')->get(),
            'manuscript'    => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'     => Countries::all(),
            'actions'       => SubmissionLog::AUTHOR_VISIBLE,
            'canScreen'     => false,
            'conflict'      => false,
            'candidates'    => collect(),
            'heading'       => 'Naskah Saya',
            'backUrl'       => route('journal.editorial.assigned.index', $journal),
            'backLabel'     => 'Naskah Saya',
            'downloadRoute' => 'journal.editorial.assigned.files.download',
        ]);
    }

    public function downloadFile(Journal $journal, Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadFileAsSectionEditor', $submission);

        abort_unless(in_array($file->file_stage, self::FILE_STAGES, true), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
