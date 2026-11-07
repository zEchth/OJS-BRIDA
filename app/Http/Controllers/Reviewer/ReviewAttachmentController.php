<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reviewer\UploadReviewAttachmentRequest;
use App\Models\Journal;
use App\Models\Review;
use App\Models\SubmissionFile;
use App\Services\ReviewAttachmentManager;
use App\Services\ReviewBlockedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Lampiran review milik reviewer. Selalu lewat controller + Policy; tidak ada URL publik. */
class ReviewAttachmentController extends Controller
{
    public function store(UploadReviewAttachmentRequest $request, Journal $journal, Review $review, ReviewAttachmentManager $attachments): RedirectResponse
    {
        try {
            $attachments->add($review, $request->user(), $request->file('file'));
        } catch (ReviewBlockedException $e) {
            return $this->back($journal, $review)->withErrors(['file' => $e->getMessage()]);
        }

        return $this->back($journal, $review)->with('status', 'Lampiran ditambahkan.');
    }

    public function destroy(Request $request, Journal $journal, Review $review, SubmissionFile $file, ReviewAttachmentManager $attachments): RedirectResponse
    {
        $this->authorizeOwn($request, $journal, $review, 'manageAttachments');

        try {
            $attachments->remove($review, $request->user(), $file);
        } catch (ReviewBlockedException $e) {
            return $this->back($journal, $review)->withErrors(['review' => $e->getMessage()]);
        }

        return $this->back($journal, $review)->with('status', 'Lampiran dihapus.');
    }

    public function download(Request $request, Journal $journal, Review $review, SubmissionFile $file): StreamedResponse
    {
        $this->authorizeOwn($request, $journal, $review);
        abort_unless($file->review_id === $review->id, 404);
        Gate::authorize('downloadAttachment', [$review, $file]);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }

    /** Review orang lain atau jurnal lain = 404; selebihnya diputuskan Policy (403). */
    private function authorizeOwn(Request $request, Journal $journal, Review $review, ?string $ability = null): void
    {
        abort_unless(
            $review->reviewer_id === $request->user()->id && $review->round->submission->journal_id === $journal->id,
            404
        );

        if ($ability !== null) {
            Gate::authorize($ability, $review);
        }
    }

    private function back(Journal $journal, Review $review): RedirectResponse
    {
        return redirect()->route('journal.review.show', [$journal, $review]);
    }
}
