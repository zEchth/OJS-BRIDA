<?php

namespace App\Http\Controllers\Manage;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Services\SubmissionTerminationBlockedException;
use App\Services\SubmissionTerminator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Naskah yang sudah diterima dan belum terbit, untuk Admin Jurnal. Admin Jurnal tidak membuka isi naskah:
 * daftar ini hanya memuat identitas, status, dan edisi, serta satu aksi: menghentikan naskah.
 */
class AcceptedSubmissionController extends Controller
{
    public function index(Request $request, Journal $journal): View
    {
        $query = Submission::query()
            ->where('journal_id', $journal->id)
            ->whereIn('status', array_map(fn (SubmissionStatus $status) => $status->value, SubmissionStatus::terminable()))
            ->with(['section:id,name', 'issueArticle.issue']);

        if ($request->filled('q')) {
            $like = '%'.addcslashes(trim((string) $request->query('q')), '%_\\').'%';
            $query->where('title', 'like', $like);
        }

        $status = SubmissionStatus::tryFrom((string) $request->query('status'));
        if ($status !== null && $status->canBeTerminated()) {
            $query->where('status', $status->value);
        }

        return view('manage.accepted', [
            'journal'     => $journal,
            'submissions' => $query->orderByDesc('updated_at')->paginate(15)->withQueryString(),
            'statuses'    => collect(SubmissionStatus::terminable())->mapWithKeys(fn (SubmissionStatus $s) => [$s->value => $s->label()])->all(),
        ]);
    }

    public function terminate(Request $request, Journal $journal, Submission $submission, SubmissionTerminator $terminator): RedirectResponse
    {
        abort_unless($submission->journal_id === $journal->id, 404);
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
            return back()->withErrors(['termination' => $e->getMessage()]);
        }

        return redirect()->route('journal.manage.accepted.index', $journal)
            ->with('status', "Naskah {$submission->display_id} dihentikan. Alasan dikirim ke author.");
    }
}
