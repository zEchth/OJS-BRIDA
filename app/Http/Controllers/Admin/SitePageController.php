<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalTemplate;
use App\Models\SiteContact;
use App\Models\SitePage;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SitePageController extends Controller
{
    public function index(): View
    {
        return view('admin.site-pages.index', [
            'pages'   => SitePage::orderBy('sort_order')->orderBy('id')->get(),
            'contact' => SiteContact::current(),
        ]);
    }

    public function show(SitePage $sitePage): View
    {
        return view('admin.site-pages.show', [
            'page'         => $sitePage,
            'html'         => RichText::render($sitePage->content),
            'userCount'    => $sitePage->isPrivacyPolicy() ? User::count() : 0,
            'consentCount' => $sitePage->isPrivacyPolicy() && $sitePage->effective_at ? User::where('privacy_accepted_at', '>=', $sitePage->effective_at)->count() : 0,
        ]);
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

        $status = 'Halaman disimpan.';

        // Kebijakan Privasi: tanggal berlaku diisi saat pertama diaktifkan, dan diperbarui bila Admin Sistem meminta
        // persetujuan ulang. Pengguna yang menyetujui sebelum tanggal itu diminta menyetujui lagi saat masuk.
        if ($sitePage->isPrivacyPolicy() && $data['is_active'] && ($sitePage->effective_at === null || $request->boolean('require_reacceptance'))) {
            $data['effective_at'] = now();
            $status               = 'Kebijakan Privasi disimpan dan berlaku sekarang. Pengguna yang belum menyetujui versi ini akan diminta menyetujuinya saat masuk.';
        }

        $sitePage->update($data);

        return redirect()->route('admin.site-pages.show', $sitePage)->with('status', $status);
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
