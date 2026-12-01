<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\DeadlineStage;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Models\Review;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Services\CopyeditingAssigner;
use App\Services\EditorialDecider;
use App\Services\ReviewBlockedException;
use App\Services\ScreeningBlockedException;
use App\Services\ScreeningDecider;
use App\Services\SectionEditorReassigner;
use App\Services\StageDueDate;
use App\Services\SubmissionTerminationBlockedException;
use App\Services\SubmissionTerminator;
use App\Support\CopyeditingPanel;
use App\Support\Countries;
use App\Support\ProductionPanel;
use App\Support\ReviewTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Detail naskah di sisi editorial (EIC): data lengkap, berkas tahap submission, dan riwayat. */
class SubmissionController extends Controller
{
    /** Tahap berkas yang bisa diunduh EIC pada fase ini. */
    private const FILE_STAGES = ['submission'];

    /** Tahap berkas yang boleh diunduh: naskah awal dan berkas revisi. */
    private const DOWNLOAD_STAGES = ['submission', 'revision'];

    /** Semua Naskah: daftar baca-saja seluruh naskah jurnal selain draft. */
    public function index(Request $request, Journal $journal): View
    {
        $search  = trim((string) $request->query('q'));
        $status  = SubmissionStatus::tryFrom((string) $request->query('status'));
        $status  = $status === SubmissionStatus::Draft ? null : $status;
        $section = $journal->sections()->whereKey((int) $request->query('seksi'))->first();
        $overdue = $request->boolean('terlambat');

        $submissions = $journal->submissions()
            ->reorder()
            ->where('status', '!=', SubmissionStatus::Draft->value)
            ->when($overdue, fn ($query) => $query->overdue())
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($section, fn ($query) => $query->where('section_id', $section->id))
            ->with(['author:id,name', 'section:id,name', 'sectionEditor:id,name'])
            ->when($overdue, fn ($query) => $query->orderBy('due_at'), fn ($query) => $query->orderByDesc('updated_at'))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.submissions-index', [
            'overdue'       => $overdue,
            'journal'       => $journal,
            'submissions'   => $submissions,
            'search'        => $search,
            'status'        => $status,
            'section'       => $section,
            'sections'      => $journal->sections()->pluck('name', 'id')->all(),
            'statusOptions' => collect(SubmissionStatus::cases())
                ->reject(fn (SubmissionStatus $case) => $case === SubmissionStatus::Draft)
                ->mapWithKeys(fn (SubmissionStatus $case) => [$case->value => $case->label()])
                ->all(),
        ]);
    }

    public function show(Journal $journal, Submission $submission): View
    {
        Gate::authorize('viewAsEditor', $submission);

        $submission->load(['section', 'manuscriptType', 'author', 'contributors']);

        $user = request()->user();

        // EIC yang penulis naskah ini tidak mendapat data review apa pun (identitas reviewer, komentar rahasia,
        // rekomendasi, keputusan, riwayat berpelaku); hanya yang juga terlihat di halaman author (temuan audit F04)
        $canSeeReviews = $user->can('viewReviewsAsEditor', $submission);

        $reviews = $canSeeReviews
            ? $submission->reviews()->with(['reviewer:id,name,email', 'revisions', 'files', 'round'])->orderBy('reviews.id')->get()
            : collect();

        $latest    = $submission->reviewRounds()->reorder('round_number', 'desc')->first();
        $canDecide = $user->can('decide', $submission);

        return view('editorial.submission-show', [
            'backUrl'          => $submission->status === SubmissionStatus::AwaitingDecision ? route('journal.editorial.decisions', $journal) : null,
            'backLabel'        => $submission->status === SubmissionStatus::AwaitingDecision ? 'Menunggu Keputusan' : null,
            'heading'          => $submission->status === SubmissionStatus::AwaitingDecision ? 'Menunggu Keputusan' : null,
            'recommendations'  => $canSeeReviews ? $submission->recommendations()->with('sectionEditor:id,name')->get() : collect(),
            'canRecommend'     => false,
            'revisions'        => $submission->revisions()->whereIn('status', [SubmissionRevision::STATUS_SUBMITTED, SubmissionRevision::STATUS_CHECKED])->with(['files', 'decision', 'checker:id,name'])->get(),
            'canCheckRevision' => false,
            'canDecide'        => $canDecide,
            'decisionReviews'  => $canDecide && $latest !== null
                ? $reviews->filter(fn (Review $review) => $review->review_round_id === $latest->id && $review->status === Review::STATUS_COMPLETED)->values()
                : collect(),
            'hasRecommendation' => $canSeeReviews && $latest !== null && $latest->recommendations()->exists(),
            'decisions'         => $canSeeReviews
                ? EditorialDecision::where('submission_id', $submission->id)->where('decision_stage', EditorialDecision::STAGE_REVIEW)->with(['editor:id,name', 'revision'])->latest('id')->get()
                : collect(),
            'revisionDueDefault' => StageDueDate::for($journal->id, DeadlineStage::Revision, now())?->toDateString(),
            'reviewPanel'        => $reviews->isNotEmpty(),
            'copyeditingPanel'   => CopyeditingPanel::for($submission, request()->user(), app(CopyeditingAssigner::class)),
            'productionPanel'    => ProductionPanel::for($submission, request()->user()),
            'rounds'             => ReviewTimeline::build($submission, $reviews, true),
            'reviews'            => $reviews,
            'currentRoundId'     => $latest?->id,
            'canManage'          => false,
            'reviewerQuery'      => '',
            'reviewerHits'       => collect(),
            'reviewFileRoute'    => 'journal.editorial.submissions.reviews.files.download',
            'ready'              => $submission->isReadyForEvaluation(),
            'journal'            => $journal,
            'submission'         => $submission,
            'files'              => $submission->files()->whereIn('file_stage', self::FILE_STAGES)->orderBy('file_type')->orderBy('id')->get(),
            'history'            => $canSeeReviews
                ? $submission->logs()->with('user:id,name')->get()
                : $submission->logs()->visibleToAuthor()->get()->each(fn (SubmissionLog $log) => $log->setAttribute('description', null)->setRelation('user', null)),
            'manuscript'              => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'               => Countries::all(),
            'actions'                 => SubmissionLog::EDITORIAL_LABELS,
            'sectionEditorCandidates' => request()->user()->can('reassignSectionEditor', $submission) ? app(SectionEditorReassigner::class)->candidates($submission) : collect(),
            'canTerminate'            => request()->user()->can('terminate', $submission),
            'canScreen'               => $submission->status === SubmissionStatus::Submitted && request()->user()->can('screen', $submission),
            'awaitingFix'             => $submission->status === SubmissionStatus::ReturnedForFix && request()->user()->can('screen', $submission),
            'returnNotes'             => in_array($submission->status, [SubmissionStatus::Submitted, SubmissionStatus::ReturnedForFix], true) && request()->user()->can('screen', $submission)
                ? $submission->editorialDecisions()->where('decision', EditorialDecision::RETURN_FOR_FIX)->with('editor:id,name')->get()
                : collect(),
            'conflict'   => $submission->isWrittenBy($user),
            'candidates' => $submission->section->assignableEditors()->get(['users.id', 'users.name', 'users.email']),
        ]);
    }

    /** Meloloskan naskah ke review sekaligus menugaskan Section Editor. */
    public function sendToReview(Request $request, Journal $journal, Submission $submission, ScreeningDecider $decider): RedirectResponse
    {
        Gate::authorize('screen', $submission);

        $data = $request->validate(
            [
                'section_editor_id'           => ['required', 'integer'],
                'internal_notes'              => ['nullable', 'string', 'max:2000'],
                'confirm_anonymized'          => ['accepted'],
                'forward_supplementary_ids'   => ['nullable', 'array'],
                'forward_supplementary_ids.*' => ['integer'],
            ],
            [
                'confirm_anonymized.accepted' => 'Centang konfirmasi bahwa berkas untuk reviewer tidak memuat identitas penulis.',
                'section_editor_id.required'  => 'Pilih Section Editor.',
                'internal_notes.max'          => 'Catatan internal maksimal 2000 karakter.',
            ],
            ['section_editor_id' => 'Section Editor', 'internal_notes' => 'catatan internal']
        );

        try {
            $decided = $decider->sendToReview($submission, $request->user(), (int) $data['section_editor_id'], $data['internal_notes'] ?? null, array_map('intval', $data['forward_supplementary_ids'] ?? []));
        } catch (ScreeningBlockedException $e) {
            return back()->withInput()->withErrors([$e->field ?? 'screening' => $e->getMessage()]);
        }

        return $this->afterDecision($journal, $submission, $decided, 'Naskah diteruskan ke review dan Section Editor ditugaskan.');
    }

    /** Mengembalikan naskah agar author memperbaiki berkas, lalu mengirim ulang. */
    public function returnForFix(Request $request, Journal $journal, Submission $submission, ScreeningDecider $decider): RedirectResponse
    {
        Gate::authorize('screen', $submission);

        $data = $request->validate(
            [
                'fix_comments' => ['required', 'string', 'min:10', 'max:5000'],
                'fix_notes'    => ['nullable', 'string', 'max:2000'],
            ],
            [
                'fix_comments.required' => 'Tulis apa yang harus diperbaiki author.',
                'fix_comments.min'      => 'Catatan untuk author minimal 10 karakter.',
                'fix_comments.max'      => 'Catatan untuk author maksimal 5000 karakter.',
                'fix_notes.max'         => 'Catatan internal maksimal 2000 karakter.',
            ],
            ['fix_comments' => 'catatan untuk author', 'fix_notes' => 'catatan internal']
        );

        try {
            $decided = $decider->returnForFix($submission, $request->user(), $data['fix_comments'], $data['fix_notes'] ?? null);
        } catch (ScreeningBlockedException $e) {
            return back()->withInput()->withErrors(['screening' => $e->getMessage()]);
        }

        return $this->afterDecision($journal, $submission, $decided, 'Naskah dikembalikan kepada author untuk diperbaiki.');
    }

    /** Keputusan EIC sesudah review (accept atau reject); revisi menyusul. */
    public function decide(Request $request, Journal $journal, Submission $submission, EditorialDecider $decider): RedirectResponse
    {
        Gate::authorize('decide', $submission);

        $data = $request->validate(
            [
                'decision'                       => ['required', Rule::in(EditorialDecision::REVIEW_DECISIONS)],
                'revision_due_date'              => ['nullable', 'date', 'after:today'],
                'comments_to_author'             => ['required', 'string', 'min:10', 'max:5000'],
                'internal_notes'                 => ['nullable', 'string', 'max:2000'],
                'forward_review_ids'             => ['nullable', 'array'],
                'forward_review_ids.*'           => ['integer'],
                'forward_file_ids'               => ['nullable', 'array'],
                'forward_file_ids.*'             => ['integer'],
                'confirm_without_recommendation' => ['nullable', 'boolean'],
            ],
            [
                'decision.required'           => 'Pilih keputusan.',
                'decision.in'                 => 'Keputusan tidak dikenal.',
                'comments_to_author.required' => 'Surat untuk author wajib diisi.',
                'comments_to_author.min'      => 'Surat untuk author minimal 10 karakter.',
                'comments_to_author.max'      => 'Surat untuk author maksimal 5000 karakter.',
                'internal_notes.max'          => 'Catatan internal maksimal 2000 karakter.',
                'revision_due_date.date'      => 'Tenggat revisi bukan tanggal yang valid.',
                'revision_due_date.after'     => 'Tenggat revisi harus setelah hari ini.',
            ],
            ['decision' => 'keputusan', 'comments_to_author' => 'surat untuk author', 'internal_notes' => 'catatan internal']
        );

        try {
            $decided = $decider->decide(
                $submission,
                $request->user(),
                $data['decision'],
                $data['comments_to_author'],
                $data['internal_notes'] ?? null,
                array_map('intval', $data['forward_review_ids'] ?? []),
                array_map('intval', $data['forward_file_ids'] ?? []),
                (bool) ($data['confirm_without_recommendation'] ?? false),
                in_array($data['decision'], [EditorialDecision::MINOR_REVISION, EditorialDecision::MAJOR_REVISION], true) && filled($data['revision_due_date'] ?? null)
                    ? Carbon::parse($data['revision_due_date'])->endOfDay()
                    : null,
            );
        } catch (ReviewBlockedException $e) {
            return back()->withInput()->withErrors([$e->field ?? 'decision' => $e->getMessage()]);
        }

        $back = redirect()->route('journal.editorial.submissions.show', [$journal, $submission]);

        return $decided
            ? $back->with('status', match ($data['decision']) {
                EditorialDecision::ACCEPT => 'Naskah diterima. Keputusan dikirim ke author.',
                EditorialDecision::REJECT => 'Naskah ditolak. Keputusan dikirim ke author.',
                default                   => 'Revisi diminta. Keputusan dikirim ke author.',
            })
            : $back->withErrors(['decision' => 'Naskah ini sudah diputuskan oleh EIC lain.']);
    }

    /** Desk reject: alasan untuk author wajib, keputusan final. */
    public function deskReject(Request $request, Journal $journal, Submission $submission, ScreeningDecider $decider): RedirectResponse
    {
        Gate::authorize('screen', $submission);

        $data = $request->validate(
            [
                'comments_to_author' => ['required', 'string', 'min:10', 'max:5000'],
                'reject_notes'       => ['nullable', 'string', 'max:2000'],
            ],
            [
                'comments_to_author.required' => 'Alasan untuk author wajib diisi.',
                'comments_to_author.min'      => 'Alasan untuk author minimal 10 karakter.',
                'comments_to_author.max'      => 'Alasan untuk author maksimal 5000 karakter.',
                'reject_notes.max'            => 'Catatan internal maksimal 2000 karakter.',
            ],
            ['comments_to_author' => 'alasan untuk author', 'reject_notes' => 'catatan internal']
        );

        // Form pada naskah yang menunggu perbaikan menandai dirinya, agar form lama tidak menolak naskah yang statusnya sudah berubah
        $expected = $request->boolean('awaiting_fix') ? SubmissionStatus::ReturnedForFix : SubmissionStatus::Submitted;

        try {
            $decided = $decider->deskReject($submission, $request->user(), $data['comments_to_author'], $data['reject_notes'] ?? null, $expected);
        } catch (ScreeningBlockedException $e) {
            return back()->withInput()->withErrors(['screening' => $e->getMessage()]);
        }

        return $this->afterDecision($journal, $submission, $decided, 'Naskah ditolak (desk reject). Alasan dikirim ke author.');
    }

    /** Menghentikan naskah yang sudah diterima tetapi belum terbit; alasan wajib dan dikirim ke author. */
    public function terminate(Request $request, Journal $journal, Submission $submission, SubmissionTerminator $terminator): RedirectResponse
    {
        Gate::authorize('terminate', $submission);

        $data = $request->validate(
            ['termination_reason' => ['required', 'string', 'min:10', 'max:2000']],
            [
                'termination_reason.required' => 'Alasan penghentian wajib diisi.',
                'termination_reason.min'      => 'Alasan penghentian minimal 10 karakter.',
                'termination_reason.max'      => 'Alasan penghentian maksimal 2000 karakter.',
            ],
            ['termination_reason' => 'alasan penghentian']
        );

        try {
            $terminator->terminate($submission, $request->user(), $data['termination_reason']);
        } catch (SubmissionTerminationBlockedException $e) {
            return back()->withInput()->withErrors(['termination' => $e->getMessage()]);
        }

        return redirect()->route('journal.editorial.submissions.show', [$journal, $submission])
            ->with('status', 'Naskah dihentikan. Alasan dikirim ke author.');
    }

    private function afterDecision(Journal $journal, Submission $submission, bool $decided, string $message): RedirectResponse
    {
        $back = redirect()->route('journal.editorial.submissions.show', [$journal, $submission]);

        return $decided
            ? $back->with('status', $message)
            : $back->withErrors(['screening' => 'Naskah ini sudah diputuskan oleh EIC lain.']);
    }

    /** Mengunduh lampiran review yang sudah pernah dikirim (draft reviewer tidak terlihat). */
    public function downloadReviewFile(Journal $journal, Submission $submission, Review $review, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadReviewFileAsEditor', $submission);

        abort_unless($file->file_stage === SubmissionFile::STAGE_REVIEW && $review->wasSubmittedWith($file), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }

    public function downloadFile(Journal $journal, Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadFileAsEditor', $submission);

        abort_unless(in_array($file->file_stage, self::DOWNLOAD_STAGES, true), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
