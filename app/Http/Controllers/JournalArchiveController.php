<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\Journal;
use App\Services\PublicCatalog;
use Illuminate\View\View;

class JournalArchiveController extends Controller
{
    public function __construct(private readonly PublicCatalog $catalog) {}

    public function index(Journal $journal): View
    {
        $issues = $this->catalog->issues($journal)->paginate(12);

        return view('public.journal-archive', [
            'journal' => $journal,
            'issues'  => $issues,
            'counts'  => $this->catalog->articleCounts($issues->getCollection()),
        ]);
    }

    public function show(Journal $journal, Issue $issue): View
    {
        abort_unless($this->catalog->isVisible($issue, $journal), 404);

        return view('public.journal-issue', [
            'journal'  => $journal,
            'issue'    => $issue,
            'articles' => $this->catalog->issueArticles($issue),
        ]);
    }
}
