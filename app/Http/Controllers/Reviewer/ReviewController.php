<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Review;
use App\Models\SubmissionFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Naskah yang sedang ditelaah reviewer. Double-blind: view hanya menerima kolom naskah yang dipilih
 * eksplisit (tanpa author, co-author, riwayat, komentar untuk editor); berkas hanya yang terlihat reviewer.
 * `single_blind` dan `open` sementara diperlakukan seperti `double_blind`.
 */
class ReviewController extends Controller
{
    public function show(Request $request, Journal $journal, Review $review): View
    {
        $this->abortUnlessOwn($request, $journal, $review);
        Gate::authorize('view', $review);

        $submission = $review->round->submission()
            ->select('id', 'journal_id', 'section_id', 'manuscript_type_id', 'prefix', 'title', 'subtitle', 'abstract', 'keywords')
            ->with(['section:id,name', 'manuscriptType:id,name'])
            ->firstOrFail();

        return view('reviewer.show', [
            'journal'    => $journal,
            'review'     => $review,
            'submission' => $submission,
            'files'      => $submission->files()
                ->where('file_stage', 'submission')
                ->where('visible_to_reviewer', true)
                ->orderBy('file_type')->orderBy('id')
                ->get(['id', 'submission_id', 'file_type', 'file_name', 'file_size']),
            'manuscript' => SubmissionFile::TYPE_MANUSCRIPT,
        ]);
    }

    public function downloadFile(Request $request, Journal $journal, Review $review, SubmissionFile $file): StreamedResponse
    {
        $this->abortUnlessOwn($request, $journal, $review);
        abort_unless($file->submission_id === $review->round->submission_id, 404);
        Gate::authorize('downloadFile', [$review, $file]);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }

    /** Review milik reviewer lain atau jurnal lain diperlakukan seperti tidak ada (404). */
    private function abortUnlessOwn(Request $request, Journal $journal, Review $review): void
    {
        abort_unless(
            $review->reviewer_id === $request->user()->id && $review->round->submission->journal_id === $journal->id,
            404
        );
    }
}
