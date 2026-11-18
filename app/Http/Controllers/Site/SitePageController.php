<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\JournalTemplate;
use App\Models\SitePage;
use App\Services\PublicCatalog;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SitePageController extends Controller
{
    /** Halaman portal selalu bisa dibuka; yang kosong atau nonaktif menampilkan pesan ramah. */
    public function show(string $slug, PublicCatalog $catalog): View
    {
        abort_unless(in_array($slug, SitePage::SLUGS, true), 404);

        $page = SitePage::where('slug', $slug)->first();
        $live = $page?->is_active ? $page : null;

        return view('public.site-page', [
            'slug'     => $slug,
            'title'    => $page?->title ?? ucfirst($slug),
            'html'     => RichText::render($live?->content),
            'journals' => $slug === 'akreditasi' ? $catalog->accreditedJournals() : null,
            'since'    => $slug === SitePage::PRIVACY ? $live?->effective_at : null,
        ]);
    }

    /** Gambar yang disisipkan Admin Sistem di konten halaman portal. */
    public function media(Request $request, string $file): Response
    {
        $path = "site/page-images/{$file}";

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($path), 404);

        $response = $disk->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
        $response->setEtag(md5($path));
        $response->isNotModified($request);

        return $response;
    }
}
