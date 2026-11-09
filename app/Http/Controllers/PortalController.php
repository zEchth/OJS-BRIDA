<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Services\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(private readonly PublicCatalog $catalog) {}

    public function index(Request $request): View
    {
        $type = $request->query('type');
        $type = in_array($type, ['jurnal', 'artikel', 'penulis'], true) ? $type : 'jurnal';

        $q    = trim((string) $request->query('q', ''));
        $sort = $request->query('sort') === 'terbaru' ? 'terbaru' : 'relevan';

        $journals = null;
        $articles = null;
        $authors  = collect();

        // Pembatasan: satu jurnal aktif (slug tak dikenal berarti semua jurnal) dan tahun terbit
        $journalFilter = Journal::active()->where('slug', (string) $request->query('jurnal'))->first();
        $year          = preg_match('/^\d{4}$/', (string) $request->query('tahun')) ? (int) $request->query('tahun') : null;

        if ($type === 'artikel' && $q !== '') {
            $articles = $this->catalog->searchArticles($q, $journalFilter, $year, $sort)->paginate(self::PER_PAGE)->withQueryString();
        }

        if ($type === 'penulis' && $q !== '') {
            $authors  = $this->catalog->matchingAuthors($q, $journalFilter);
            $articles = $this->catalog->searchByAuthor($q, $journalFilter, $sort)->paginate(self::PER_PAGE)->withQueryString();
        }

        if ($type === 'jurnal' && $q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $like    = '%'.$escaped.'%';

            $journals = Journal::active()
                ->with('currentAccreditation')
                ->where(function ($where) use ($like) {
                    $where->where('name', 'like', $like)
                        ->orWhere('abbreviation', 'like', $like)
                        ->orWhere('publisher', 'like', $like);
                })
                ->when(
                    $sort === 'terbaru',
                    fn ($query) => $query->latest(),
                    fn ($query) => $query->orderByRaw('(name LIKE ?) DESC, name ASC', [$escaped.'%'])
                )
                ->paginate(6)
                ->withQueryString();
        }

        return view('public.portal', [
            'type'           => $type,
            'q'              => $q,
            'sort'           => $sort,
            'journals'       => $journals,
            'articles'       => $articles,
            'authors'        => $authors,
            'journalFilter'  => $journalFilter,
            'year'           => $year,
            'journalOptions' => Journal::active()->orderBy('name')->get(['id', 'name', 'slug']),
            'yearOptions'    => $type === 'artikel' ? $this->catalog->publishedYears($journalFilter) : [],
        ]);
    }
}
