<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\EditorialMember;
use App\Models\EditorialRole;
use App\Models\Journal;
use App\Models\JournalPage;
use App\Models\JournalTemplate;
use App\Services\JournalProvisioner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EditorialTeamController extends Controller
{
    public function index(Journal $journal, JournalProvisioner $provisioner): View
    {
        $provisioner->ensureEditorialRoles($journal);

        $roles = $journal->editorialRoles()->with('members')->get();
        $intro = $journal->pages()->where('slug', 'editorial-board')->first();

        return view('manage.team', compact('journal', 'roles', 'intro'));
    }

    /** Membuat hanya halaman pengantar (editorial-board) bila belum ada, lalu membukanya untuk disunting. */
    public function createIntro(Journal $journal): RedirectResponse
    {
        $page = JournalPage::firstOrCreate(
            ['journal_id' => $journal->id, 'slug' => 'editorial-board'],
            ['title' => 'Editorial Board', 'sort_order' => (int) $journal->pages()->max('sort_order') + 1, 'is_active' => false]
        );

        return redirect()->route('journal.manage.pages.edit', [$journal, $page]);
    }

    public function storeRole(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:80', Rule::unique('editorial_roles', 'name')->where('journal_id', $journal->id)]],
            ['name.unique' => 'Peran dengan nama ini sudah ada.'],
            ['name' => 'nama peran']
        );

        EditorialRole::create([
            'journal_id' => $journal->id,
            'name'       => $data['name'],
            'sort_order' => (int) $journal->editorialRoles()->max('sort_order') + 1,
        ]);

        return back()->with('status', 'Peran ditambahkan.');
    }

    public function updateRole(Request $request, Journal $journal, EditorialRole $editorialRole): RedirectResponse
    {
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:80', Rule::unique('editorial_roles', 'name')->where('journal_id', $journal->id)->ignore($editorialRole->id)]],
            ['name.unique' => 'Peran dengan nama ini sudah ada.'],
            ['name' => 'nama peran']
        );

        $editorialRole->update($data);

        return back()->with('status', 'Peran diubah.');
    }

    public function destroyRole(Journal $journal, EditorialRole $editorialRole): RedirectResponse
    {
        $photos = $editorialRole->members()->whereNotNull('photo_path')->pluck('photo_path');
        $editorialRole->delete();
        $photos->each(fn ($path) => $this->deleteStored($path));

        return back()->with('status', 'Peran dan anggotanya dihapus.');
    }

    public function moveRole(Request $request, Journal $journal, EditorialRole $editorialRole): RedirectResponse
    {
        $this->move($request, $journal->editorialRoles()->get(), $editorialRole);

        return back();
    }

    public function createMember(Request $request, Journal $journal): View
    {
        $roles = $journal->editorialRoles()->get();

        return view('manage.team-member', [
            'journal' => $journal,
            'member'  => new EditorialMember(['editorial_role_id' => $request->integer('role') ?: $roles->first()?->id]),
            'roles'   => $roles,
        ]);
    }

    public function storeMember(Request $request, Journal $journal): RedirectResponse
    {
        $data = $this->validated($request, $journal);

        $member             = new EditorialMember($data);
        $member->journal_id = $journal->id;
        $member->sort_order = (int) EditorialMember::where('editorial_role_id', $data['editorial_role_id'])->max('sort_order') + 1;
        $member->photo_path = $this->storePhoto($request, $journal);
        $member->save();

        return redirect()->route('journal.manage.team.index', $journal)->with('status', 'Anggota ditambahkan.');
    }

    public function editMember(Journal $journal, EditorialMember $editorialMember): View
    {
        return view('manage.team-member', [
            'journal' => $journal,
            'member'  => $editorialMember,
            'roles'   => $journal->editorialRoles()->get(),
        ]);
    }

    public function updateMember(Request $request, Journal $journal, EditorialMember $editorialMember): RedirectResponse
    {
        $data = $this->validated($request, $journal);

        $oldPhoto = $editorialMember->photo_path;
        $photo    = $this->storePhoto($request, $journal);

        if ($photo) {
            $data['photo_path'] = $photo;
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }

        if ((int) $data['editorial_role_id'] !== $editorialMember->editorial_role_id) {
            $data['sort_order'] = (int) EditorialMember::where('editorial_role_id', $data['editorial_role_id'])->max('sort_order') + 1;
        }

        $editorialMember->update($data);

        if ($oldPhoto && $oldPhoto !== $editorialMember->photo_path) {
            $this->deleteStored($oldPhoto);
        }

        return redirect()->route('journal.manage.team.index', $journal)->with('status', 'Anggota disimpan.');
    }

    public function destroyMember(Journal $journal, EditorialMember $editorialMember): RedirectResponse
    {
        $photo = $editorialMember->photo_path;
        $editorialMember->delete();
        $this->deleteStored($photo);

        return redirect()->route('journal.manage.team.index', $journal)->with('status', 'Anggota dihapus.');
    }

    public function moveMember(Request $request, Journal $journal, EditorialMember $editorialMember): RedirectResponse
    {
        $this->move($request, $editorialMember->role->members()->get(), $editorialMember);

        return back();
    }

    /**
     * Menukar urutan dengan tetangganya. Urutan dinormalkan dulu supaya nilai kembar tidak membuat tombol macet.
     *
     * @param  Collection<int, Model>  $siblings
     */
    private function move(Request $request, $siblings, $target): void
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($siblings, $target, $direction) {
            $ids   = $siblings->pluck('id')->values()->all();
            $index = array_search($target->id, $ids, true);
            $swap  = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! isset($ids[$swap])) {
                return;
            }

            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];

            foreach ($ids as $position => $id) {
                $siblings->firstWhere('id', $id)->update(['sort_order' => $position + 1]);
            }
        });
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Journal $journal): array
    {
        $request->merge(['show_email' => $request->boolean('show_email')]);

        $data = $request->validate(
            [
                'editorial_role_id' => ['required', Rule::exists('editorial_roles', 'id')->where('journal_id', $journal->id)],
                'name'              => ['required', 'string', 'max:150'],
                'affiliation'       => ['nullable', 'string', 'max:200'],
                'orcid'             => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
                'email'             => ['nullable', 'email', 'max:150'],
                'show_email'        => ['boolean'],
                'photo'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            [
                'orcid.regex' => 'ORCID harus berformat 0000-0000-0000-0000.',
                'photo.image' => 'Berkas harus berupa gambar.',
                'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
                'photo.max'   => 'Ukuran foto maksimal 5 MB.',
            ],
            ['editorial_role_id' => 'peran', 'name' => 'nama', 'affiliation' => 'afiliasi', 'photo' => 'foto']
        );

        unset($data['photo']);

        return $data;
    }

    private function storePhoto(Request $request, Journal $journal): ?string
    {
        $file = $request->file('photo');

        if (! $file) {
            return null;
        }

        return $file->storeAs(
            "journals/{$journal->id}/team",
            str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()),
            ['disk' => JournalTemplate::DISK],
        ) ?: null;
    }

    private function deleteStored(?string $path): void
    {
        if ($path) {
            Storage::disk(JournalTemplate::DISK)->delete($path);
        }
    }
}
