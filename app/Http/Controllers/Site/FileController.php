<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\JournalLink;
use App\Models\JournalTemplate;
use App\Services\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Berkas publik jurnal (sampul jurnal dan edisi, logo tautan sidebar, dan template aktif), selalu disajikan lewat controller. */
class FileController extends Controller
{
    public function cover(Request $request, Journal $journal): Response
    {
        abort_unless($journal->cover_image, 404);

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($journal->cover_image), 404);

        // Nama berkas berupa UUID baru di setiap unggahan, jadi aman dipakai sebagai ETag
        $response = $disk->response($journal->cover_image, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
        $response->setEtag(md5($journal->cover_image));

        $response->isNotModified($request);

        return $response;
    }

    /** Sampul edisi. Sebelum edisi terbit (dan setelah diarsipkan) hanya pengelola edisi yang bisa melihatnya, tanpa cache bersama. */
    public function issueCover(Request $request, Journal $journal, Issue $issue, PublicCatalog $catalog): Response
    {
        $isPublic = $catalog->isVisible($issue, $journal);

        abort_unless($isPublic || $request->user()?->can('view', $issue), 404);
        abort_unless($issue->cover_image, 404);

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($issue->cover_image), 404);

        $response = $disk->response($issue->cover_image, null, [
            'Cache-Control' => $isPublic ? 'public, max-age=86400' : 'private, no-store',
        ]);
        $response->setEtag(md5($issue->cover_image));
        $response->isNotModified($request);

        return $response;
    }

    /** Logo tautan sidebar. Nama berkas UUID baru di setiap unggahan, jadi aman dipakai sebagai ETag. */
    public function link(Request $request, Journal $journal, JournalLink $link): Response
    {
        abort_unless($link->image_path, 404);

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($link->image_path), 404);

        $response = $disk->response($link->image_path, null, ['Cache-Control' => 'public, max-age=86400']);
        $response->setEtag(md5($link->image_path));
        $response->isNotModified($request);

        return $response;
    }

    /** Gambar yang disisipkan Admin Jurnal di konten halaman. */
    public function media(Request $request, Journal $journal, string $file): Response
    {
        $path = "journals/{$journal->id}/page-images/{$file}";

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($path), 404);

        $response = $disk->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
        $response->setEtag(md5($path));
        $response->isNotModified($request);

        return $response;
    }

    public function template(Journal $journal, JournalTemplate $template): Response
    {
        abort_unless($template->is_active, 404);

        if ($template->isLink()) {
            return redirect()->away($template->url);
        }

        return Storage::disk($template->disk)->download($template->storage_path, $template->file_name);
    }
}
