<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\EditorRecommendation;
use App\Models\Journal;
use App\Models\Review;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Models\User;
use App\Services\CopyeditingAssigner;
use App\Services\RecommendationSender;
use App\Services\ReviewBlockedException;
use App\Services\ReviewInvitationManager;
use App\Services\RevisionBlockedException;
use App\Services\RevisionChecker;
use App\Support\CopyeditingPanel;
use App\Support\Countries;
use App\Support\ProductionPanel;
use App\Support\ReviewTimeline;
use App\Support\SectionEditorStats;
use App\Support\Workload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Naskah Saya untuk Section Editor: naskah yang ditugaskan kepadanya di jurnal URL. */
class AssignedSubmissionController extends Controller
{
    /** Tahap berkas yang bisa diunduh Section Editor pada fase ini. */
    private const FILE_STAGES = ['submission'];

    /** Tahap berkas yang boleh diunduh: naskah awal dan berkas revisi. */
    private const DOWNLOAD_STAGES = ['submission', 'revision'];

    /** Filter daftar; sama dengan definisi kartu di dasbor Section Editor. */
    public const FILTERS = [
        'aktif'            => 'Masih berjalan',
        'perlu_reviewer'   => 'Perlu reviewer',
        'siap_dievaluasi'  => 'Hanya yang siap dievaluasi',
        'revisi_diperiksa' => 'Revisi menunggu diperiksa',
        'production'       => 'Production',
        'terlambat'        => 'Terlambat',
    ];

    public function index(Request $request, Journal $journal): View
    {
        $search = trim((string) $request->query('q'));
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? (string) $request->query('filter') : null;

        $submissions = $journal->submissions()
            ->reorder()
            ->assignedToEditor($request->user())
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->when($filter === 'aktif', fn ($query) => $query->active())
            ->when($filter === 'perlu_reviewer', fn ($query) => $query->needsReviewer())
            ->when($filter === 'siap_dievaluasi', fn ($query) => $query->readyForEvaluation())
            ->when($filter === 'revisi_diperiksa', fn ($query) => $query->revisionAwaitingCheck())
            ->when($filter === 'production', fn ($query) => $query->where('status', SubmissionStatus::InProduction->value))
            ->when($filter === 'terlambat', fn ($query) => $query->overdue())
            ->with(['author:id,name', 'section:id,name'])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.assigned-index', [
            'readyIds'    => Submission::whereIn('id', $submissions->pluck('id'))->readyForEvaluation()->pluck('id')->all(),
            'journal'     => $journal,
            'stats'       => SectionEditorStats::for($request->user(), $journal),
            'submissions' => $submissions,
            'search'      => $search,
            'filter'      => $filter,
            'filters'     => self::FILTERS,
        ]);
    }

    public function show(Request $request, Journal $journal, Submission $submission, ReviewInvitationManager $invitations): View
    {
        Gate::authorize('viewAsSectionEditor', $submission);

        $submission->load(['section', 'manuscriptType', 'author', 'contributors']);

        $canManage = $request->user()->can('manageReviews', $submission);
        $search    = trim((string) $request->query('cari_reviewer'));
        $reviews   = $submission->reviews()->with(['reviewer:id,name,email', 'revisions', 'files', 'round'])->orderBy('reviews.id')->get();

        return view('editorial.submission-show', [
            'reviewPanel'      => true,
            'copyeditingPanel' => CopyeditingPanel::for($submission, request()->user(), app(CopyeditingAssigner::class)),
            'productionPanel'  => ProductionPanel::for($submission, request()->user()),
            'rounds'           => ReviewTimeline::build($submission, $reviews, false),
            'reviewFileRoute'  => 'journal.editorial.assigned.reviews.files.download',
            'ready'            => $submission->isReadyForEvaluation(),
            'reviews'          => $reviews,
            'currentRoundId'   => $submission->reviewRounds()->reorder('round_number', 'desc')->value('id'),
            'canManage'        => $canManage,
            'recommendations'  => $submission->recommendations()->get(),
            'revisions'        => $submission->revisions()->whereIn('status', [SubmissionRevision::STATUS_SUBMITTED, SubmissionRevision::STATUS_CHECKED])->with(['files', 'decision', 'checker:id,name'])->get(),
            'canCheckRevision' => $request->user()->can('checkRevision', $submission),
            'canRecommend'     => $request->user()->can('sendRecommendation', $submission),
            'completedCount'   => $reviews->filter(fn (Review $review) => $review->status === Review::STATUS_COMPLETED && $review->round->isOpen())->count(),
            'activeCount'      => $reviews->filter(fn (Review $review) => in_array($review->status, [Review::STATUS_INVITED, Review::STATUS_ACCEPTED], true) && $review->round->isOpen())->count(),
            'reviewerQuery'    => $search,
            'reviewerHits'     => $canManage && $search !== '' ? $this->searchReviewers($invitations, $submission, $search) : collect(),
            'journal'          => $journal,
            'submission'       => $submission,
            'files'            => $submission->files()->whereIn('file_stage', self::FILE_STAGES)->orderBy('file_type')->orderBy('id')->get(),
            'history'          => $submission->logs()->with('user:id,name')->get(),
            'manuscript'       => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'        => Countries::all(),
            'actions'          => SubmissionLog::EDITORIAL_LABELS,
            'canScreen'        => false,
            'conflict'         => false,
            'candidates'       => collect(),
            'heading'          => 'Semua naskah',
            'backUrl'          => route('journal.editorial.assigned.index', $journal),
            'backLabel'        => 'Semua naskah',
            'downloadRoute'    => 'journal.editorial.assigned.files.download',
        ]);
    }

    /**
     * Saran reviewer untuk kolom cari (diketik langsung tanpa menekan Cari). Kata kunci kosong
     * mengembalikan kandidat pertama menurut nama.
     */
    public function reviewerCandidates(Request $request, Journal $journal, Submission $submission, ReviewInvitationManager $invitations): JsonResponse
    {
        Gate::authorize('manageReviews', $submission);

        $reviewers = $this->searchReviewers($invitations, $submission, trim((string) $request->query('q')));
        $load      = Workload::reviewers($journal, $reviewers->pluck('id'));

        return response()->json(
            $reviewers
                ->map(fn (User $reviewer) => ['id' => $reviewer->id, 'name' => $reviewer->name, 'email' => $reviewer->email, 'coauthor' => $submission->listsAsCoauthor($reviewer), 'interests' => $reviewer->interestTags(), 'workload' => $load[$reviewer->id]])
                ->values()
        );
    }

    /**
     * Kandidat reviewer yang namanya atau emailnya memuat kata kunci, paling banyak 10.
     *
     * @return Collection<int, User>
     */
    private function searchReviewers(ReviewInvitationManager $invitations, Submission $submission, string $search): Collection
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return $invitations->candidates($submission)
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like)))
            ->limit(10)
            ->get(['users.id', 'users.name', 'users.email', 'users.interests']);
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

    /** Mengirim rekomendasi ke EIC; menutup ronde dan memindahkan naskah ke menunggu keputusan. */
    public function recommend(Request $request, Journal $journal, Submission $submission, RecommendationSender $sender): RedirectResponse
    {
        Gate::authorize('sendRecommendation', $submission);

        $data = $request->validate(
            [
                'recommendation'  => ['required', Rule::in(EditorRecommendation::RECOMMENDATIONS)],
                'comments_to_eic' => ['nullable', 'string', 'max:5000'],
                'confirm_active'  => ['nullable', 'boolean'],
            ],
            ['recommendation.required' => 'Pilih rekomendasi.', 'recommendation.in' => 'Rekomendasi tidak dikenal.'],
            ['recommendation' => 'rekomendasi', 'comments_to_eic' => 'komentar untuk EIC']
        );

        try {
            $sender->send($submission, $request->user(), $data['recommendation'], $data['comments_to_eic'] ?? null, (bool) ($data['confirm_active'] ?? false));
        } catch (ReviewBlockedException $e) {
            return $this->backToShow($journal, $submission)->withInput()->withErrors([$e->field ?? 'recommendation' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $submission)->with('status', 'Rekomendasi dikirim ke EIC. Ronde review ditutup.');
    }

    /** Memeriksa revisi author; cabang tanpa review ulang mengirim rekomendasi baru ke EIC. */
    public function checkRevision(Request $request, Journal $journal, Submission $submission, RevisionChecker $checker): RedirectResponse
    {
        Gate::authorize('checkRevision', $submission);

        $data = $request->validate(
            [
                'needs_re_review'             => ['required', 'boolean'],
                'confirm_anonymized'          => [Rule::when($request->boolean('needs_re_review'), ['accepted'])],
                'forward_supplementary_ids'   => ['nullable', 'array'],
                'forward_supplementary_ids.*' => ['integer'],
                'check_notes'                 => ['nullable', 'string', 'max:5000'],
                'recommendation'              => [Rule::requiredIf(! $request->boolean('needs_re_review')), 'nullable', Rule::in(EditorRecommendation::RECOMMENDATIONS)],
                'comments_to_eic'             => ['nullable', 'string', 'max:5000'],
            ],
            ['confirm_anonymized.accepted' => 'Centang konfirmasi bahwa berkas revisi dan balasan author tidak memuat identitas penulis.', 'needs_re_review.required' => 'Pilih apakah revisi perlu review ulang.', 'recommendation.required' => 'Pilih rekomendasi.', 'recommendation.in' => 'Rekomendasi tidak dikenal.'],
            ['recommendation' => 'rekomendasi', 'check_notes' => 'catatan pemeriksaan', 'comments_to_eic' => 'komentar untuk EIC']
        );

        try {
            $checker->check($submission, $request->user(), (bool) $data['needs_re_review'], $data['check_notes'] ?? null, $data['recommendation'] ?? null, $data['comments_to_eic'] ?? null, array_map('intval', $data['forward_supplementary_ids'] ?? []));
        } catch (RevisionBlockedException $e) {
            return $this->backToShow($journal, $submission)->withInput()->withErrors([$e->field ?? 'revision' => $e->getMessage()]);
        }

        return $this->backToShow($journal, $submission)->with('status', $data['needs_re_review']
            ? 'Ronde review baru dimulai. Reviewer sebelumnya diundang kembali; batalkan atau tambah reviewer sesuai kebutuhan.'
            : 'Revisi diperiksa dan rekomendasi dikirim ke EIC.');
    }

    /** Menyembunyikan kembali berkas pendukung yang sudah diteruskan ke reviewer. */
    public function hideFromReviewers(Journal $journal, Submission $submission, SubmissionFile $file): RedirectResponse
    {
        Gate::authorize('manageReviews', $submission);
        abort_unless(
            $file->submission_id === $submission->id
                && $file->file_type === SubmissionFile::TYPE_SUPPLEMENTARY
                && in_array($file->file_stage, self::FILE_STAGES, true),
            404
        );

        $file->update(['visible_to_reviewer' => false]);

        return $this->backToShow($journal, $submission)->with('status', 'Berkas disembunyikan dari reviewer.');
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

        abort_unless(in_array($file->file_stage, self::DOWNLOAD_STAGES, true), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
