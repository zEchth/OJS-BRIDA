<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalPage;
use App\Models\JournalTemplate;
use App\Services\JournalProvisioner;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(Journal $journal): View
    {
        $pages = JournalPage::where('journal_id', $journal->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $missingStandard = count(array_diff(JournalProvisioner::standardSlugs(), $pages->pluck('slug')->all())) > 0;

        return view('manage.pages', compact('journal', 'pages', 'missingStandard'));
    }

    /** Menambah halaman kustom (selalu dimulai nonaktif). */
    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $request->merge([
            'slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title'))),
        ]);

        $data = $request->validate(
            [
                'title' => ['required', 'string', 'max:150'],
                'slug'  => [
                    'required', 'string', 'max:100',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique('journal_pages', 'slug')->where('journal_id', $journal->id),
                ],
            ],
            [
                'slug.unique' => 'Alamat halaman ini sudah dipakai halaman lain.',
                'slug.regex'  => 'Alamat hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            ],
            ['title' => 'judul halaman', 'slug' => 'alamat halaman']
        );

        $page = JournalPage::create([
            'journal_id' => $journal->id,
            'slug'       => $data['slug'],
            'title'      => $data['title'],
            'sort_order' => (int) JournalPage::where('journal_id', $journal->id)->max('sort_order') + 1,
            'is_active'  => false,
        ]);

        return redirect()
            ->route('journal.manage.pages.edit', [$journal, $page])
            ->with('status', 'Halaman dibuat. Isi kontennya, lalu aktifkan.');
    }

    /** Melengkapi 7 halaman Quick Menu standar yang belum ada. */
    public function defaults(Journal $journal, JournalProvisioner $provisioner): RedirectResponse
    {
        $count = $provisioner->ensurePages($journal);

        return back()->with('status', $count > 0
            ? "{$count} halaman standar dibuat (nonaktif). Isi kontennya lalu aktifkan."
            : 'Semua halaman standar sudah ada.');
    }

    public function edit(Journal $journal, JournalPage $page): View
    {
        return view('manage.page-edit', compact('journal', 'page'));
    }

    public function update(Request $request, Journal $journal, JournalPage $page): RedirectResponse
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate(
            [
                'title'      => ['required', 'string', 'max:150'],
                'content'    => ['nullable', 'string', 'max:50000'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
                'is_active'  => ['boolean'],
            ],
            [],
            ['title' => 'judul halaman', 'content' => 'konten', 'sort_order' => 'urutan']
        );

        $data['content'] = RichText::sanitize($data['content'] ?? null);

        if ($data['is_active'] && blank($data['content'])) {
            return back()->withInput()->withErrors([
                'is_active' => 'Isi konten terlebih dahulu sebelum mengaktifkan halaman.',
            ]);
        }

        $page->update($data);

        return redirect()
            ->route('journal.manage.pages.index', $journal)
            ->with('status', 'Halaman disimpan.');
    }

    /** Unggah gambar untuk disisipkan di editor teks kaya. */
    public function image(Request $request, Journal $journal): JsonResponse
    {
        $request->validate(
            ['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']],
            [
                'image.image' => 'Berkas harus berupa gambar.',
                'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
                'image.max'   => 'Ukuran gambar maksimal 5 MB.',
            ],
            ['image' => 'gambar']
        );

        $file = $request->file('image');
        $name = str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());

        $file->storeAs("journals/{$journal->id}/page-images", $name, ['disk' => JournalTemplate::DISK]);

        return response()->json(['url' => route('journal.media', [$journal, $name])]);
    }

    public function destroy(Journal $journal, JournalPage $page): RedirectResponse
    {
        $page->delete();

        return redirect()
            ->route('journal.manage.pages.index', $journal)
            ->with('status', 'Halaman dihapus.');
    }
}
