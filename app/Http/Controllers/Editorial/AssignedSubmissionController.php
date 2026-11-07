<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Review;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Services\ReviewBlockedException;
use App\Services\ReviewInvitationManager;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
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
            'readyIds'    => Submission::whereIn('id', $submissions->pluck('id'))->readyForEvaluation()->pluck('id')->all(),
            'journal'     => $journal,
            'submissions' => $submissions,
            'search'      => $search,
        ]);
    }

    public function show(Request $request, Journal $journal, Submission $submission, ReviewInvitationManager $invitations): View
    {
        Gate::authorize('viewAsSectionEditor', $submission);

        $submission->load(['section', 'manuscriptType', 'author', 'contributors']);

        $canManage = $request->user()->can('manageReviews', $submission);
        $search    = trim((string) $request->query('cari_reviewer'));
        $reviews   = $submission->reviews()->with(['reviewer:id,name,email', 'revisions', 'files'])->orderBy('reviews.id')->get();

        return view('editorial.submission-show', [
            'reviewPanel'     => true,
            'reviewFileRoute' => 'journal.editorial.assigned.reviews.files.download',
            'ready'           => $submission->isReadyForEvaluation(),
            'reviews'         => $reviews,
            'canManage'       => $canManage,
            'reviewerQuery'   => $search,
            'reviewerHits'    => $canManage && $search !== ''
                ? $invitations->candidates($submission)
                    ->where(fn ($query) => $query->where('users.name', 'like', '%'.addcslashes($search, '%_\\').'%')
                        ->orWhere('users.email', 'like', '%'.addcslashes($search, '%_\\').'%'))
                    ->limit(10)->get(['users.id', 'users.name', 'users.email'])
                : collect(),
            'journal'       => $journal,
            'submission'    => $submission,
            'files'         => $submission->files()->whereIn('file_stage', self::FILE_STAGES)->orderBy('file_type')->orderBy('id')->get(),
            'history'       => $submission->logs()->with('user:id,name')->get(),
            'manuscript'    => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'     => Countries::all(),
            'actions'       => SubmissionLog::EDITORIAL_LABELS,
            'canScreen'     => false,
            'conflict'      => false,
            'candidates'    => collect(),
            'heading'       => 'Naskah Saya',
            'backUrl'       => route('journal.editorial.assigned.index', $journal),
            'backLabel'     => 'Naskah Saya',
            'downloadRoute' => 'journal.editorial.assigned.files.download',
        ]);
    }

    /** Mengundang reviewer; undangan pertama membuat ronde 1. */
    public function invite(Request $request, Journal $journal, Submission $submission, ReviewInvitationManager $invitations): RedirectResponse
    {
        Gate::authorize('manageReviews', $submission);

        $data = $request->validate(
            ['reviewer_id' => ['required', 'integer']],
            ['reviewer_id.required' => 'Pilih reviewer.'],
            ['reviewer_id' => 'reviewer']
        );

        try {
            $review = $invitations->invite($submission, $request->user(), (int) $data['reviewer_id']);
        } catch (ReviewBlockedException $e) {
            return $this->backToShow($journal, $submission)->withErrors([$e->field ?? 'review' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $submission)->with('status', "{$review->reviewer->name} diundang sebagai reviewer.");
    }

    /** Membatalkan undangan atau review yang berjalan. */
    public function cancelReview(Request $request, Journal $journal, Submission $submission, Review $review, ReviewInvitationManager $invitations): RedirectResponse
    {
        Gate::authorize('manageReviews', $submission);

        try {
            $invitations->cancel($submission, $review, $request->user());
        } catch (ReviewBlockedException $e) {
            return $this->backToShow($journal, $submission)->withErrors(['review' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $submission)->with('status', 'Undangan reviewer dibatalkan.');
    }

    /** Mengunduh lampiran review yang sudah pernah dikirim (draft reviewer tidak terlihat). */
    public function downloadReviewFile(Journal $journal, Submission $submission, Review $review, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadReviewFileAsSectionEditor', $submission);

        abort_unless($file->file_stage === SubmissionFile::STAGE_REVIEW && $review->wasSubmittedWith($file), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }

    private function backToShow(Journal $journal, Submission $submission): RedirectResponse
    {
        return redirect()->route('journal.editorial.assigned.show', [$journal, $submission]);
    }

    public function downloadFile(Journal $journal, Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadFileAsSectionEditor', $submission);

        abort_unless(in_array($file->file_stage, self::FILE_STAGES, true), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
