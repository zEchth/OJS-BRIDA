<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\SubmissionRequirement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RequirementController extends Controller
{
    public function index(Journal $journal): View
    {
        $items = SubmissionRequirement::where('journal_id', $journal->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('manage.requirements', [
            'journal'   => $journal,
            'items'     => $items,
            'templates' => $journal->templates()->with('manuscriptType')->get(),
            'types'     => $journal->manuscriptTypes()->pluck('name', 'id')->all(),
            'languages' => TemplateController::LANGUAGES,
        ]);
    }

    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $request->merge(['is_required' => $request->boolean('is_required')]);

        $data = $request->validate(
            [
                'content'     => ['required', 'string', 'max:1000'],
                'is_required' => ['boolean'],
            ],
            [],
            ['content' => 'isi persyaratan']
        );

        SubmissionRequirement::create([
            'journal_id'  => $journal->id,
            'content'     => $data['content'],
            'is_required' => $data['is_required'],
            'is_active'   => true,
            'sort_order'  => (int) SubmissionRequirement::where('journal_id', $journal->id)->max('sort_order') + 1,
        ]);

        return redirect()
            ->route('journal.manage.requirements.index', $journal)
            ->with('status', 'Persyaratan ditambahkan.');
    }

    /** Pengubahan kini lewat modal di daftar; alamat lama diarahkan ke daftar (404 tetap untuk butir jurnal lain). */
    public function edit(Journal $journal, SubmissionRequirement $requirement): RedirectResponse
    {
        return redirect()->route('journal.manage.requirements.index', $journal);
    }

    public function update(Request $request, Journal $journal, SubmissionRequirement $requirement): RedirectResponse
    {
        $request->merge([
            'is_required' => $request->boolean('is_required'),
            'is_active'   => $request->boolean('is_active'),
        ]);

        $data = $request->validate(
            [
                'content'     => ['required', 'string', 'max:1000'],
                'is_required' => ['boolean'],
                'is_active'   => ['boolean'],
            ],
            [],
            ['content' => 'isi persyaratan']
        );

        $requirement->update($data);

        return redirect()
            ->route('journal.manage.requirements.index', $journal)
            ->with('status', 'Persyaratan disimpan.');
    }

    /** Menaikkan atau menurunkan urutan satu butir. */
    public function move(Request $request, Journal $journal, SubmissionRequirement $requirement): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ])['direction'];

        $ids = SubmissionRequirement::where('journal_id', $journal->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $index = array_search($requirement->id, $ids, true);
        $swap  = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || $swap < 0 || $swap >= count($ids)) {
            return back();
        }

        [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];

        // Nomor urut disusun ulang 1..n agar tidak pernah ada nilai kembar
        foreach ($ids as $position => $id) {
            SubmissionRequirement::whereKey($id)->update(['sort_order' => $position + 1]);
        }

        return back();
    }

    public function destroy(Journal $journal, SubmissionRequirement $requirement): RedirectResponse
    {
        $requirement->delete();

        return redirect()
            ->route('journal.manage.requirements.index', $journal)
            ->with('status', 'Persyaratan dihapus.');
    }
}
