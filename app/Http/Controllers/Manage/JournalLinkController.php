<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalLink;
use App\Models\JournalTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Logo bertautan sidebar publik jurnal ("Diindeks oleh" dan "Tools"), dikelola Admin Jurnal. */
class JournalLinkController extends Controller
{
    public function index(Journal $journal): View
    {
        return view('manage.links', [
            'journal' => $journal,
            'groups'  => JournalLink::groups(),
            'links'   => $journal->links()->get()->each->setRelation('journal', $journal)->groupBy('group'),
        ]);
    }

    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $this->validated($request, $journal);

        $link             = new JournalLink($data);
        $link->journal_id = $journal->id;
        $link->sort_order = (int) $journal->links()->where('group', $data['group'])->max('sort_order') + 1;
        $link->image_path = $this->storeImage($request, $journal);
        $link->save();

        return redirect()->route('journal.manage.links.index', $journal)->with('status', 'Tautan ditambahkan.');
    }

    public function update(Request $request, Journal $journal, JournalLink $link): RedirectResponse
    {
        $data = $this->validated($request, $journal, $link);

        $oldImage = $link->image_path;
        $image    = $this->storeImage($request, $journal);

        if ($image) {
            $data['image_path'] = $image;
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        if ($data['group'] !== $link->group) {
            $data['sort_order'] = (int) $journal->links()->where('group', $data['group'])->max('sort_order') + 1;
        }

        $link->update($data);

        if ($oldImage && $oldImage !== $link->image_path) {
            $this->deleteStored($oldImage);
        }

        return redirect()->route('journal.manage.links.index', $journal)->with('status', 'Tautan disimpan.');
    }

    public function destroy(Journal $journal, JournalLink $link): RedirectResponse
    {
        $image = $link->image_path;
        $link->delete();
        $this->deleteStored($image);

        return redirect()->route('journal.manage.links.index', $journal)->with('status', 'Tautan dihapus.');
    }

    /** Menukar urutan dengan tetangga sekelompok. Urutan dinormalkan dulu supaya nilai kembar tidak membuat tombol macet. */
    public function move(Request $request, Journal $journal, JournalLink $link): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($journal, $link, $direction): void {
            $siblings = $journal->links()->where('group', $link->group)->lockForUpdate()->get();
            $ids      = $siblings->pluck('id')->values()->all();
            $index    = array_search($link->id, $ids, true);
            $swap     = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! isset($ids[$swap])) {
                return;
            }

            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];

            foreach ($ids as $position => $id) {
                $siblings->firstWhere('id', $id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    /** @return array{group: string, name: string, url: string, is_active: bool} */
    private function validated(Request $request, Journal $journal, ?JournalLink $link = null): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate(
            [
                'group'     => ['required', Rule::in(array_keys(JournalLink::groups()))],
                'name'      => ['required', 'string', 'max:100'],
                'url'       => ['required', 'url:https', 'max:500'],
                'is_active' => ['boolean'],
                'image'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.JournalLink::MAX_IMAGE_KB],
            ],
            [
                'group.in'    => 'Pilih kelompok dari daftar.',
                'url.url'     => 'Tautan harus berupa alamat lengkap yang diawali https://.',
                'image.image' => 'Berkas harus berupa gambar.',
                'image.mimes' => 'Logo harus berformat JPG, PNG, atau WEBP.',
                'image.max'   => 'Ukuran logo maksimal 1 MB.',
            ],
            ['group' => 'kelompok', 'name' => 'nama', 'url' => 'tautan', 'image' => 'logo']
        );

        $movingIn = $link === null || $link->group !== $data['group'];

        if ($movingIn && $journal->links()->where('group', $data['group'])->count() >= JournalLink::MAX_PER_GROUP) {
            throw ValidationException::withMessages([
                'group' => 'Kelompok ini sudah berisi '.JournalLink::MAX_PER_GROUP.' tautan. Hapus yang tidak dipakai terlebih dahulu.',
            ]);
        }

        unset($data['image']);

        return $data;
    }

    private function storeImage(Request $request, Journal $journal): ?string
    {
        $file = $request->file('image');

        if (! $file) {
            return null;
        }

        return $file->storeAs(
            "journals/{$journal->id}/links",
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
