<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Services\ArticleCitation;
use App\Services\PublicCatalog;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Halaman artikel terbit dan unduhan galley PDF. Path penyimpanan tidak pernah dibuka; berkas selalu dialirkan lewat sini. */
class ArticleController extends Controller
{
    public function __construct(
        private readonly PublicCatalog $catalog,
        private readonly ArticleCitation $citation,
    ) {}

    public function show(Journal $journal, int $article): View
    {
        $submission = $this->catalog->findArticle($journal, $article);
        abort_if($submission === null, 404);

        $keywords = collect(explode(',', (string) $submission->metadata?->keywords))->map(fn ($keyword) => trim($keyword))->filter()->values();

        return view('public.article', [
            'keywords'   => $keywords,
            'similar'    => $this->catalog->similarArticles($submission, $keywords->all()),
            'journal'    => $journal,
            'submission' => $submission,
            'issue'      => $submission->issueArticle?->issue,
            'pages'      => $submission->issueArticle,
            'apa'        => $this->citation->apa($submission),
        ]);
    }

    public function download(Journal $journal, int $article, int $galley): Response
    {
        $submission = $this->catalog->findArticle($journal, $article);
        abort_if($submission === null, 404);

        $file = $submission->publicGalleys->firstWhere('id', $galley);
        abort_if($file === null, 404);

        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->storage_path), 404);

        return $disk->download($file->storage_path, $file->file_name);
    }

    /** Unduhan sitasi BibTeX atau RIS; artikel yang tidak terbit tidak bisa disitasi. */
    public function cite(Journal $journal, int $article, string $format): Response
    {
        $submission = $this->catalog->findArticle($journal, $article);
        abort_if($submission === null, 404);

        [$content, $fileName, $mediaType] = $this->citation->download($submission, $format);

        return response($content, 200, [
            'Content-Type'        => $mediaType.'; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }
}
