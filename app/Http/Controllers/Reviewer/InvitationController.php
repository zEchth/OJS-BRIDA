<?php

namespace App\Http\Controllers\Reviewer;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Review;
use App\Services\ReviewBlockedException;
use App\Services\ReviewResponder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman reviewer: Undangan (menunggu jawaban) dan Review Berjalan (sudah diterima). Hanya data
 * milik reviewer di jurnal URL; view tidak pernah menerima data author (double-blind).
 */
class InvitationController extends Controller
{
    public function index(Request $request, Journal $journal): View
    {
        $invitations = $this->ownReviews($request, $journal, Review::STATUS_INVITED)
            ->orderByRaw('response_due_at is null')
            ->orderBy('response_due_at')
            ->orderBy('reviews.id')
            ->paginate(10);

        return view('reviewer.invitations', ['journal' => $journal, 'invitations' => $invitations]);
    }

    public function active(Request $request, Journal $journal): View
    {
        $reviews = $this->ownReviews($request, $journal, Review::STATUS_ACCEPTED)
            ->orderByRaw('deadline is null')
            ->orderBy('deadline')
            ->orderBy('reviews.id')
            ->paginate(10);

        return view('reviewer.active', ['journal' => $journal, 'reviews' => $reviews]);
    }

    public function accept(Request $request, Journal $journal, Review $review, ReviewResponder $responder): RedirectResponse
    {
        $this->abortUnlessOwn($request, $journal, $review);

        try {
            $responder->accept($review, $request->user());
        } catch (ReviewBlockedException $e) {
            return redirect()->route('journal.review.invitations', $journal)->withErrors(['invitation' => $e->getMessage()]);
        }

        return redirect()->route('journal.review.active', $journal)->with('status', 'Undangan diterima. Selamat menelaah.');
    }

    public function decline(Request $request, Journal $journal, Review $review, ReviewResponder $responder): RedirectResponse
    {
        $this->abortUnlessOwn($request, $journal, $review);

        $data = $request->validate(
            ['decline_reason' => ['required', 'string', 'min:5', 'max:2000']],
            [
                'decline_reason.required' => 'Alasan menolak wajib diisi.',
                'decline_reason.min'      => 'Alasan menolak minimal 5 karakter.',
                'decline_reason.max'      => 'Alasan menolak maksimal 2000 karakter.',
            ]
        );

        try {
            $responder->decline($review, $request->user(), $data['decline_reason']);
        } catch (ReviewBlockedException $e) {
            return redirect()->route('journal.review.invitations', $journal)->withErrors(['invitation' => $e->getMessage()]);
        }

        return redirect()->route('journal.review.invitations', $journal)->with('status', 'Undangan ditolak. Section Editor akan diberi tahu.');
    }

    /**
     * Review milik reviewer ini di jurnal URL dengan status tertentu, pada naskah yang masih dalam review.
     *
     * @return Builder<Review>
     */
    private function ownReviews(Request $request, Journal $journal, string $status): Builder
    {
        return Review::query()
            ->where('reviews.reviewer_id', $request->user()->id)
            ->where('reviews.status', $status)
            ->whereHas('round', fn ($round) => $round
                ->where('status', 'open')
                ->whereHas('submission', fn ($submission) => $submission
                    ->where('journal_id', $journal->id)
                    ->where('status', SubmissionStatus::InReview->value)))
            ->with(['round.submission' => fn ($submission) => $submission->select('id', 'journal_id', 'section_id', 'title', 'abstract'), 'round.submission.section:id,name']);
    }

    /** Undangan orang lain atau jurnal lain diperlakukan seperti tidak ada (404). */
    private function abortUnlessOwn(Request $request, Journal $journal, Review $review): void
    {
        abort_unless(
            $review->reviewer_id === $request->user()->id && $review->round->submission->journal_id === $journal->id,
            404
        );
    }
}
