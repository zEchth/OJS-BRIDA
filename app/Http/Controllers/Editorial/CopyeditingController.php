<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\RoleSlug;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\CopyeditCloser;
use App\Services\CopyeditingAssigner;
use App\Services\CopyeditingBlockedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Copyediting di sisi editorial: EIC melihat seluruh jurnal, Section Editor hanya naskah yang ditugaskan kepadanya. */
class CopyeditingController extends Controller
{
    public function index(Request $request, Journal $journal): View
    {
        $user   = $request->user();
        $search = trim((string) $request->query('q'));
        $isEic  = $user->hasRole(RoleSlug::Eic, $journal);

        $submissions = $journal->submissions()
            ->reorder()
            ->where('status', SubmissionStatus::InCopyediting->value)
            ->when(! $isEic, fn ($query) => $query->assignedToEditor($user))
            ->when($isEic, fn ($query) => $query->where('author_id', '!=', $user->id)
                ->whereDoesntHave('contributors', fn ($contributors) => $contributors->where('user_id', $user->id)))
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->with(['author:id,name', 'section:id,name', 'sectionEditor:id,name', 'copyediting.copyeditor:id,name'])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.copyediting-index', [
            'journal'     => $journal,
            'submissions' => $submissions,
            'search'      => $search,
        ]);
    }

    public function assign(Request $request, Journal $journal, Submission $submission, CopyeditingAssigner $assigner): RedirectResponse
    {
        Gate::authorize('assignCopyEditor', $submission);

        // Tenggat lama yang terisi ulang di form tidak ditolak walau sudah lewat; hanya tenggat yang diubah wajib setelah hari ini
        $unchangedDue = $submission->copyediting?->due_date?->toDateString() === $request->input('due_date');

        $data = $request->validate(
            [
                'copyeditor_id' => ['required', 'integer'],
                'due_date'      => $unchangedDue ? ['nullable', 'date'] : ['nullable', 'date', 'after:today'],
                'notes'         => ['nullable', 'string', 'max:2000'],
            ],
            [
                'copyeditor_id.required' => 'Pilih Copy Editor.',
                'due_date.date'          => 'Tenggat bukan tanggal yang valid.',
                'due_date.after'         => 'Tenggat harus setelah hari ini.',
                'notes.max'              => 'Catatan maksimal 2000 karakter.',
            ],
            ['copyeditor_id' => 'Copy Editor']
        );

        try {
            $assigner->assign(
                $submission,
                $request->user(),
                (int) $data['copyeditor_id'],
                filled($data['due_date'] ?? null) ? Carbon::parse($data['due_date'])->endOfDay() : null,
                $data['notes'] ?? null
            );
        } catch (CopyeditingBlockedException $e) {
            return redirect($this->detailRoute($request->user(), $journal, $submission))
                ->withInput()
                ->withErrors([$e->field ?? 'general' => $e->getMessage()]);
        }

        return redirect($this->detailRoute($request->user(), $journal, $submission))
            ->with('status', 'Copy Editor ditugaskan.');
    }

    /** Menutup copyediting: tugas selesai dan naskah masuk production. */
    public function close(Request $request, Journal $journal, Submission $submission, CopyeditCloser $closer): RedirectResponse
    {
        Gate::authorize('closeCopyediting', $submission);

        try {
            $closer->close($submission, $request->user());
        } catch (CopyeditingBlockedException $e) {
            return redirect($this->detailRoute($request->user(), $journal, $submission))->withErrors([$e->field ?? 'general' => $e->getMessage()]);
        }

        return redirect($this->detailRoute($request->user(), $journal, $submission))->with('status', 'Copyediting ditutup. Naskah masuk tahap produksi.');
    }

    /** Mengunduh hasil sunting untuk EIC dan Section Editor; hanya berkas tahap copyedit milik naskah ini. */
    public function downloadFile(Journal $journal, Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('viewCopyediting', $submission);

        abort_unless($file->file_stage === SubmissionFile::STAGE_COPYEDIT, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }

    /** Halaman detail naskah tempat bagian Copyediting tampil: EIC di Semua Naskah, Section Editor di Naskah Saya. */
    private function detailRoute(User $user, Journal $journal, Submission $submission): string
    {
        return $user->can('viewAsEditor', $submission)
            ? route('journal.editorial.submissions.show', [$journal, $submission])
            : route('journal.editorial.assigned.show', [$journal, $submission]);
    }
}
