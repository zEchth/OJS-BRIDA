<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Review;
use App\Models\SubmissionFile;
use App\Services\ReviewBlockedException;
use App\Services\ReviewSubmitter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Naskah yang sedang ditelaah reviewer. Double-blind: view hanya menerima kolom naskah yang dipilih
 * eksplisit (tanpa author, co-author, riwayat, komentar untuk editor); berkas hanya yang terlihat reviewer,
 * dengan nama netral (SubmissionFile::reviewerName) pada daftar dan unduhan.
 * Form jurnal belum menyediakan pilihan jenis review; `single_blind` dan `open` (bila ada di data lama) diperlakukan seperti `double_blind`.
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

        $revision = $review->round->triggeringRevision();

        return view('reviewer.show', [
            'journal'        => $journal,
            'review'         => $review,
            'submission'     => $submission,
            'authorResponse' => $revision?->author_response,
            'files'          => $submission->files()
                ->when($revision === null, fn ($query) => $query->where('file_stage', SubmissionFile::STAGE_SUBMISSION))
                ->when($revision !== null, fn ($query) => $query->where('file_stage', SubmissionFile::STAGE_REVISION)->where('revision_id', $revision->id))
                ->where('visible_to_reviewer', true)
                ->orderBy('file_type')->orderBy('id')
                ->get(['id', 'submission_id', 'revision_id', 'file_stage', 'file_type', 'file_name', 'storage_path', 'file_size']),
            'manuscript'      => SubmissionFile::TYPE_MANUSCRIPT,
            'canSubmit'       => $request->user()->can('submit', $review),
            'canEdit'         => $request->user()->can('edit', $review),
            'canAttach'       => $request->user()->can('manageAttachments', $review),
            'attachments'     => $review->currentFiles(),
            'attachmentMax'   => SubmissionFile::REVIEW_ATTACHMENT_MAX_COUNT,
            'revisions'       => $review->revisions,
            'recommendations' => collect(Review::RECOMMENDATIONS)->mapWithKeys(fn (string $value) => [$value => (new Review(['recommendation' => $value]))->recommendationLabel()])->all(),
        ]);
    }

    /** Riwayat: review yang sudah dikirim, ditolak, atau dibatalkan. */
    public function history(Request $request, Journal $journal): View
    {
        $reviews = Review::query()
            ->where('reviews.reviewer_id', $request->user()->id)
            ->whereIn('reviews.status', [Review::STATUS_COMPLETED, Review::STATUS_DECLINED, Review::STATUS_CANCELLED])
            ->whereHas('round.submission', fn ($submission) => $submission->where('journal_id', $journal->id))
            ->with(['round.submission' => fn ($submission) => $submission->select('id', 'journal_id', 'title'), 'round'])
            ->orderByDesc('reviews.updated_at')
            ->orderByDesc('reviews.id')
            ->paginate(10);

        return view('reviewer.history', ['journal' => $journal, 'reviews' => $reviews]);
    }

    /** Mengirim review; pengiriman pertama = versi 1. */
    public function submit(Request $request, Journal $journal, Review $review, ReviewSubmitter $submitter): RedirectResponse
    {
        $this->abortUnlessOwn($request, $journal, $review);
        Gate::authorize('submit', $review);

        $data = $this->validated($request);

        try {
            $submitter->submit($review, $request->user(), $data);
        } catch (ReviewBlockedException $e) {
            return redirect()->route('journal.review.show', [$journal, $review])->withErrors(['review' => $e->getMessage()]);
        }

        return redirect()->route('journal.review.show', [$journal, $review])->with('status', 'Review terkirim. Terima kasih.');
    }

    /** Mengubah review yang sudah dikirim; setiap perubahan menjadi versi baru di riwayat. */
    public function update(Request $request, Journal $journal, Review $review, ReviewSubmitter $submitter): RedirectResponse
    {
        $this->abortUnlessOwn($request, $journal, $review);
        Gate::authorize('edit', $review);

        $data = $this->validated($request);
        $back = redirect()->route('journal.review.show', [$journal, $review]);

        try {
            $changed = $submitter->update($review, $request->user(), $data);
        } catch (ReviewBlockedException $e) {
            return $back->withErrors(['review' => $e->getMessage()]);
        }

        return $back->with('status', $changed ? 'Review diperbarui. Section Editor diberi tahu.' : 'Tidak ada perubahan pada review.');
    }

    /**
     * @return array{recommendation: string, comments_to_author: string, comments_to_editor: string|null}
     */
    private function validated(Request $request): array
    {
        return $request->validate(
            [
                'recommendation'     => ['required', Rule::in(Review::RECOMMENDATIONS)],
                'comments_to_author' => ['required', 'string', 'min:10', 'max:5000'],
                'comments_to_editor' => ['nullable', 'string', 'max:5000'],
            ],
            [
                'recommendation.required'     => 'Pilih rekomendasi.',
                'recommendation.in'           => 'Rekomendasi tidak valid.',
                'comments_to_author.required' => 'Komentar untuk author wajib diisi.',
                'comments_to_author.min'      => 'Komentar untuk author minimal 10 karakter.',
                'comments_to_author.max'      => 'Komentar untuk author maksimal 5000 karakter.',
                'comments_to_editor.max'      => 'Komentar untuk editor maksimal 5000 karakter.',
            ]
        );
    }

    public function downloadFile(Request $request, Journal $journal, Review $review, SubmissionFile $file): StreamedResponse
    {
        $this->abortUnlessOwn($request, $journal, $review);
        abort_unless($file->submission_id === $review->round->submission_id, 404);
        Gate::authorize('downloadFile', [$review, $file]);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->reviewerName($review->round->submission));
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
