<?php

namespace App\Http\Controllers\Author;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Support\Countries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Naskah Saya: daftar dan detail naskah milik author yang login. */
class MySubmissionController extends Controller
{
    /** Tahap berkas yang boleh dilihat author. Tahap lain (mis. lampiran review) tersembunyi secara bawaan. */
    private const FILE_STAGES_VISIBLE_TO_AUTHOR = ['submission'];

    public function index(Request $request): View
    {
        $status = SubmissionStatus::tryFrom((string) $request->query('status'));

        $submissions = Submission::query()
            ->where('author_id', $request->user()->id)
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->with('journal:id,name')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('author.submissions-index', [
            'submissions'   => $submissions,
            'status'        => $status,
            'statusOptions' => collect(SubmissionStatus::cases())->mapWithKeys(fn (SubmissionStatus $case) => [$case->value => $case->label()])->all(),
        ]);
    }

    public function show(Submission $submission): View
    {
        Gate::authorize('view', $submission);

        $submission->load(['journal', 'section', 'manuscriptType', 'contributors']);

        return view('author.submission-show', [
            'submission'    => $submission,
            'files'         => $submission->files()->whereIn('file_stage', self::FILE_STAGES_VISIBLE_TO_AUTHOR)->get(),
            'history'       => $submission->logs()->visibleToAuthor()->get(),
            'manuscript'    => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'     => Countries::all(),
            'historyLabels' => SubmissionLog::AUTHOR_VISIBLE,
            'ownActions'    => SubmissionLog::AUTHOR_OWN_ACTIONS,
        ]);
    }
}
