<?php

namespace App\Http\Controllers\Author;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionLog;
use App\Models\SubmissionRevision;
use App\Services\DraftCleaner;
use App\Services\SubmissionFixer;
use App\Services\SubmissionWithdrawer;
use App\Support\AuthorDecisionLetters;
use App\Support\AuthorSubmissionStats;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Naskah: daftar dan detail naskah milik author yang login. */
class MySubmissionController extends Controller
{
    /** Tahap berkas yang boleh dilihat author. Tahap lain (mis. lampiran review) tersembunyi secara bawaan. */
    private const FILE_STAGES_VISIBLE_TO_AUTHOR = ['submission'];

    public function index(Request $request): View
    {
        $filter      = (string) $request->query('status');
        $needsAuthor = $filter === AuthorSubmissionStats::NEEDS_AUTHOR_FILTER;
        $status      = SubmissionStatus::tryFrom($filter);
        $search      = trim((string) $request->query('q'));

        $statusOptions = [AuthorSubmissionStats::NEEDS_AUTHOR_FILTER => 'Perlu revisi atau perbaikan']
            + collect(SubmissionStatus::cases())->mapWithKeys(fn (SubmissionStatus $case) => [$case->value => $case->label()])->all();

        // Pilihan jurnal hanya yang memuat naskah author ini
        $journals = Journal::query()
            ->whereIn('id', Submission::query()->where('author_id', $request->user()->id)->select('journal_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
        $journal = $journals->firstWhere('slug', (string) $request->query('jurnal'));

        $submissions = Submission::query()
            ->where('author_id', $request->user()->id)
            ->when($journal, fn ($query) => $query->where('journal_id', $journal->id))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($needsAuthor, fn ($query) => $query->whereIn('status', array_column(AuthorSubmissionStats::NEEDS_AUTHOR_STATUSES, 'value')))
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->with('journal:id,name')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('author.submissions-index', [
            'submissions'   => $submissions,
            'status'        => $needsAuthor || $status ? $filter : null,
            'search'        => $search,
            'journal'       => $journal,
            'journals'      => $journals->pluck('name', 'slug')->all(),
            'stats'         => AuthorSubmissionStats::for($request->user()),
            'statusOptions' => $statusOptions,
        ]);
    }

    /** Menghapus draft beserta semua berkasnya (baris dan objek S3). Naskah terkirim tidak bisa dihapus. */
    public function destroy(Submission $submission, DraftCleaner $drafts): RedirectResponse
    {
        Gate::authorize('delete', $submission);

        $drafts->discard($submission);

        return redirect()->route('submissions.index')->with('status', 'Draft dihapus.');
    }

    /** Menarik naskah terkirim selama belum diterima; alasan opsional dicatat di riwayat. */
    public function withdraw(Request $request, Submission $submission, SubmissionWithdrawer $withdrawer): RedirectResponse
    {
        // Permintaan ulang oleh pemilik pada naskah yang sudah ditarik cukup kembali ke detail tanpa mengubah apa pun
        if ($submission->author_id === $request->user()->id && $submission->status === SubmissionStatus::Withdrawn) {
            return redirect()->route('submissions.show', $submission);
        }

        Gate::authorize('withdraw', $submission);

        $data = $request->validate(
            ['reason' => ['nullable', 'string', 'max:1000']],
            ['reason.max' => 'Alasan maksimal 1000 karakter.'],
            ['reason' => 'alasan']
        );

        if (! $withdrawer->withdraw($submission, $request->user(), $data['reason'] ?? null)) {
            abort(403);
        }

        return redirect()->route('submissions.show', $submission)->with('status', 'Naskah ditarik.');
    }

    public function show(Submission $submission): View
    {
        Gate::authorize('view', $submission);

        $submission->load(['journal', 'section', 'manuscriptType', 'contributors']);

        $canRevise = request()->user()->can('revise', $submission);

        return view('author.submission-show', [
            'submission'         => $submission,
            'files'              => $submission->files()->whereIn('file_stage', self::FILE_STAGES_VISIBLE_TO_AUTHOR)->get(),
            'history'            => $submission->logs()->visibleToAuthor()->get(),
            'manuscript'         => SubmissionFile::TYPE_MANUSCRIPT,
            'countries'          => Countries::all(),
            'screeningRejection' => $submission->status === SubmissionStatus::DeskRejected
                ? EditorialDecision::where('submission_id', $submission->id)->where('decision', EditorialDecision::DESK_REJECT)->latest('id')->value('comments_to_author')
                : null,
            'fix' => request()->user()->can('fixFiles', $submission)
                ? [
                    'note'        => EditorialDecision::where('submission_id', $submission->id)->where('decision', EditorialDecision::RETURN_FOR_FIX)->latest('id')->value('comments_to_author'),
                    'manuscript'  => $submission->files()->where('file_stage', SubmissionFile::STAGE_SUBMISSION)->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->first(),
                    'supplements' => $submission->files()->where('file_stage', SubmissionFile::STAGE_SUBMISSION)->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY)->orderBy('id')->get(),
                    'changed'     => SubmissionFixer::hasChanges($submission),
                ]
                : null,
            'decisions'      => AuthorDecisionLetters::for($submission),
            'canRevise'      => $canRevise,
            'activeRevision' => $canRevise ? $submission->revisions()->where('status', SubmissionRevision::STATUS_AWAITING_AUTHOR)->latest('revision_number')->first() : null,
            'revisions'      => $submission->revisions()->whereIn('status', [SubmissionRevision::STATUS_SUBMITTED, SubmissionRevision::STATUS_CHECKED])->with('files')->get(),
            'copyedit'       => request()->user()->can('viewCopyedit', $submission)
                ? [
                    'copyediting' => $submission->copyediting,
                    'files'       => $submission->files()->where('file_stage', SubmissionFile::STAGE_COPYEDIT)->where('visible_to_author', true)->orderBy('id')->get(),
                    'canAnswer'   => request()->user()->can('answerCopyedit', $submission),
                ]
                : null,
            'proof' => request()->user()->can('viewProof', $submission)
                ? [
                    'proof'     => $submission->productionProof,
                    'files'     => $submission->productionFiles()->get(),
                    'canAnswer' => request()->user()->can('answerProof', $submission),
                ]
                : null,
            'historyLabels' => SubmissionLog::AUTHOR_VISIBLE,
            'ownActions'    => SubmissionLog::AUTHOR_OWN_ACTIONS,
        ]);
    }

    /** Mengunduh lampiran review yang diteruskan EIC kepada author, dengan nama netral (tanpa identitas reviewer). */
    public function downloadDecisionFile(Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('view', $submission);

        $name = AuthorDecisionLetters::downloadName($submission, $file);

        abort_if($name === null || $file->file_stage !== SubmissionFile::STAGE_REVIEW || ! $file->visible_to_author, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $name);
    }
}
