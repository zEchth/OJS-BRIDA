<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate(
            [
                'section_name'        => ['required', 'string', 'max:100', Rule::unique('sections', 'name')->where('journal_id', $journal->id)],
                'section_description' => ['nullable', 'string', 'max:1000'],
            ],
            [],
            ['section_name' => 'nama seksi', 'section_description' => 'deskripsi seksi']
        );

        Section::create([
            'journal_id'  => $journal->id,
            'name'        => $data['section_name'],
            'description' => $data['section_description'] ?? null,
            'is_active'   => true,
        ]);

        return redirect()->route('journal.manage.structure', $journal)->with('status', 'Seksi ditambahkan.');
    }

    public function edit(Journal $journal, Section $section): View
    {
        $section->load('editors');

        // Kandidat: pengguna aktif ber-peran Section Editor aktif di jurnal ini yang belum menangani seksi ini
        $candidates = $this->eligibleEditors($journal)
            ->whereNotIn('id', $section->editors->pluck('id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        return view('manage.section-edit', compact('journal', 'section', 'candidates'));
    }

    public function update(Request $request, Journal $journal, Section $section): RedirectResponse
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate(
            [
                'name'        => ['required', 'string', 'max:100', Rule::unique('sections', 'name')->where('journal_id', $journal->id)->ignore($section->id)],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_active'   => ['boolean'],
                'editors'     => ['nullable', 'array'],
                'editors.*'   => ['integer'],
            ],
            [],
            ['name' => 'nama seksi', 'description' => 'deskripsi seksi']
        );

        $section->update(Arr::only($data, ['name', 'description', 'is_active']));

        // Modal ubah seksi mengirim `sync_editors`: daftar Section Editor diganti sesuai centang. Form ubah lama tidak mengirimnya.
        if ($request->has('sync_editors')) {
            $allowed = $this->eligibleEditors($journal)->pluck('id')->merge($section->editors()->pluck('users.id'));
            $section->editors()->sync(collect($data['editors'] ?? [])->intersect($allowed)->values()->all());
        }

        return redirect()->route('journal.manage.structure', $journal)->with('status', 'Seksi diperbarui.');
    }

    public function destroy(Journal $journal, Section $section): RedirectResponse
    {
        if (DB::table('submissions')->where('section_id', $section->id)->exists()) {
            return back()->withErrors([
                'general' => 'Seksi ini sudah dipakai oleh naskah dan tidak bisa dihapus. Nonaktifkan saja agar tidak bisa dipilih author.',
            ]);
        }

        $section->delete(); // penugasan Section Editor ikut terhapus (cascade)

        return redirect()->route('journal.manage.structure', $journal)->with('status', 'Seksi dihapus.');
    }

    public function addEditor(Request $request, Journal $journal, Section $section): RedirectResponse
    {
        $data = $request->validate(
            ['user_id' => ['required', 'integer']],
            ['user_id.required' => 'Pilih Section Editor terlebih dahulu.'],
            ['user_id' => 'Section Editor']
        );

        $user = $this->eligibleEditors($journal)->whereKey($data['user_id'])->first();

        if (! $user) {
            return back()->withErrors(['user_id' => 'Pengguna ini bukan Section Editor aktif di jurnal ini.']);
        }

        $section->editors()->syncWithoutDetaching([$user->id]);

        return back()->with('status', "{$user->name} ditugaskan pada seksi ini.");
    }

    /** {editor} di-resolve lewat $section->editors(): pengguna yang bukan editor seksi ini menghasilkan 404. */
    public function removeEditor(Journal $journal, Section $section, User $editor): RedirectResponse
    {
        $section->editors()->detach($editor->id);

        return back()->with('status', "{$editor->name} tidak lagi menangani seksi ini.");
    }

    /** Pengguna aktif dengan peran Section Editor yang aktif di jurnal ini. */
    private function eligibleEditors(Journal $journal): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('journalRoles', fn ($q) => $q
                ->where('journal_id', $journal->id)
                ->where('status', 'active')
                ->whereHas('role', fn ($r) => $r->where('slug', 'section_editor')));
    }
}
