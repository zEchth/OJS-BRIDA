<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalTemplate;
use App\Models\SitePage;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SitePageController extends Controller
{
    public function index(): View
    {
        return view('admin.site-pages.index', ['pages' => SitePage::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function show(SitePage $sitePage): View
    {
        return view('admin.site-pages.show', ['page' => $sitePage, 'html' => RichText::render($sitePage->content)]);
    }

    public function edit(SitePage $sitePage): View
    {
        return view('admin.site-pages.edit', ['page' => $sitePage]);
    }

    public function update(Request $request, SitePage $sitePage): RedirectResponse
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate(
            [
                'title'     => ['required', 'string', 'max:150'],
                'content'   => ['nullable', 'string', 'max:200000'],
                'is_active' => ['boolean'],
            ],
            [],
            ['title' => 'judul halaman', 'content' => 'konten']
        );

        $data['content'] = RichText::sanitize($data['content'] ?? null);

        if ($data['is_active'] && blank($data['content'])) {
            return back()->withInput()->withErrors(['is_active' => 'Isi konten terlebih dahulu sebelum mengaktifkan halaman.']);
        }

        $sitePage->update($data);

        return redirect()->route('admin.site-pages.show', $sitePage)->with('status', 'Halaman disimpan.');
    }

    /** Unggah gambar untuk disisipkan di editor teks kaya halaman portal. */
    public function image(Request $request): JsonResponse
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

        $file->storeAs('site/page-images', $name, ['disk' => JournalTemplate::DISK]);

        return response()->json(['url' => route('site.media', $name)]);
    }
}
