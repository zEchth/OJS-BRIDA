<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\ManuscriptType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManuscriptTypeController extends Controller
{
    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate(
            [
                'type_name'        => ['required', 'string', 'max:100', Rule::unique('manuscript_types', 'name')->where('journal_id', $journal->id)],
                'type_description' => ['nullable', 'string', 'max:1000'],
            ],
            [],
            ['type_name' => 'nama jenis naskah', 'type_description' => 'deskripsi jenis naskah']
        );

        ManuscriptType::create([
            'journal_id'  => $journal->id,
            'name'        => $data['type_name'],
            'description' => $data['type_description'] ?? null,
            'is_active'   => true,
        ]);

        return redirect()->route('journal.manage.structure', $journal)->with('status', 'Jenis naskah ditambahkan.');
    }

    public function edit(Journal $journal, ManuscriptType $type): View
    {
        $this->own($journal, $type);

        return view('manage.type-edit', compact('journal', 'type'));
    }

    public function update(Request $request, Journal $journal, ManuscriptType $type): RedirectResponse
    {
        $this->own($journal, $type);

        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate(
            [
                'name'        => ['required', 'string', 'max:100', Rule::unique('manuscript_types', 'name')->where('journal_id', $journal->id)->ignore($type->id)],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_active'   => ['boolean'],
            ],
            [],
            ['name' => 'nama jenis naskah', 'description' => 'deskripsi jenis naskah']
        );

        $type->update($data);

        return redirect()->route('journal.manage.structure', $journal)->with('status', 'Jenis naskah diperbarui.');
    }

    public function destroy(Journal $journal, ManuscriptType $type): RedirectResponse
    {
        $this->own($journal, $type);

        if (DB::table('submissions')->where('manuscript_type_id', $type->id)->exists()) {
            return back()->withErrors([
                'general' => 'Jenis naskah ini sudah dipakai oleh naskah dan tidak bisa dihapus. Nonaktifkan saja agar tidak bisa dipilih author.',
            ]);
        }

        $type->delete();

        return redirect()->route('journal.manage.structure', $journal)->with('status', 'Jenis naskah dihapus.');
    }

    private function own(Journal $journal, ManuscriptType $type): void
    {
        abort_unless($type->journal_id === $journal->id, 404);
    }
}