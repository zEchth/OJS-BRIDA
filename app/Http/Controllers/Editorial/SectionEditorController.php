<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Services\SectionEditorReassigner;
use App\Services\SectionEditorReassignmentBlockedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pergantian Section Editor naskah oleh EIC dari halaman detail naskah. */
class SectionEditorController extends Controller
{
    public function update(Request $request, Journal $journal, Submission $submission, SectionEditorReassigner $reassigner): RedirectResponse
    {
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

        return back()->with('status', 'Section Editor diganti.');
    }
}
