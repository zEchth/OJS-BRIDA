<?php

namespace App\Http\Controllers\Manage;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Services\SectionEditorReassigner;
use App\Services\SectionEditorReassignmentBlockedException;
use App\Support\Workload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Penugasan Section Editor untuk Admin Jurnal. Admin Jurnal tidak membuka isi naskah: daftar ini memuat
 * identitas naskah, status, dan Section Editor saat ini, dengan satu aksi: menggantinya.
 */
class EditorAssignmentController extends Controller
{
    public function index(Request $request, Journal $journal, SectionEditorReassigner $reassigner): View
    {
        $query = Submission::query()
            ->where('journal_id', $journal->id)
            ->whereNotNull('section_editor_id')
            ->whereIn('status', SubmissionStatus::active())
            ->with(['section', 'sectionEditor:id,name', 'contributors']);

        if ($request->filled('q')) {
            $like = '%'.addcslashes(trim((string) $request->query('q')), '%_\\').'%';
            $query->where('title', 'like', $like);
        }

        $submissions = $query->orderByDesc('updated_at')->paginate(15)->withQueryString();

        $editors = $submissions->getCollection()->mapWithKeys(fn (Submission $submission) => [$submission->id => $reassigner->candidates($submission)]);
        $load    = Workload::sectionEditors($journal, $editors->flatten()->pluck('id'));

        $candidates = $submissions->getCollection()->mapWithKeys(
            fn (Submission $submission) => [$submission->id => $submission->sectionEditorOptions($editors[$submission->id], $load)]
        );

        return view('manage.editors', [
            'journal'     => $journal,
            'submissions' => $submissions,
            'candidates'  => $candidates,
        ]);
    }

    public function update(Request $request, Journal $journal, Submission $submission, SectionEditorReassigner $reassigner): RedirectResponse
    {
        abort_unless($submission->journal_id === $journal->id, 404);
        Gate::authorize('reassignSectionEditor', $submission);

        $data = $request->validate(
            ['section_editor_id' => ['required', 'integer']],
            ['section_editor_id.required' => 'Pilih Section Editor pengganti.'],
            ['section_editor_id' => 'Section Editor']
        );

        try {
            $reassigner->reassign($submission, $request->user(), (int) $data['section_editor_id']);
        } catch (SectionEditorReassignmentBlockedException $e) {
            return back()->withErrors([$e->field ?? 'section_editor_id' => $e->getMessage()]);
        }

        return redirect()->route('journal.manage.editors.index', $journal)
            ->with('status', "Section Editor naskah {$submission->display_id} diganti.");
    }
}
