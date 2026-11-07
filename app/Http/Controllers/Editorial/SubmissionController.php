<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Support\Countries;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Detail naskah di sisi editorial (EIC): data lengkap, berkas tahap submission, dan riwayat. */
class SubmissionController extends Controller
{
    /** Tahap berkas yang bisa diunduh EIC pada fase ini. */
    private const FILE_STAGES = ['submission'];

    public function show(Journal $journal, Submission $submission): View
    {
        Gate::authorize('viewAsEditor', $submission);

        $submission->load(['section', 'manuscriptType', 'author', 'contributors']);

        return view('editorial.submission-show', [
            'journal'    => $journal,
            'submission' => $submission,
            'files'      => $submission->files()->whereIn('file_stage', self::FILE_STAGES)->orderBy('file_type')->orderBy('id')->get(),
            'history'    => $submission->logs()->with('user:id,name')->get(),
            'manuscript' => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'  => Countries::all(),
            'actions'    => SubmissionLog::AUTHOR_VISIBLE,
        ]);
    }

    public function downloadFile(Journal $journal, Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadFileAsEditor', $submission);

        abort_unless(in_array($file->file_stage, self::FILE_STAGES, true), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
