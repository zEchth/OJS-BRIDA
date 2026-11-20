<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Services\PublicCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(PublicCatalog $catalog): View
    {
        $journals = Journal::active()
            ->with('currentAccreditation')
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get();

        $latestIssues = $journals->mapWithKeys(fn (Journal $journal) => [$journal->id => $catalog->latestIssue($journal)]);

        return view('public.home', [
            'journals'      => $journals,
            'latestIssues'  => $latestIssues,
            'articleGroups' => $catalog->latestArticlesByJournal($journals),
            'stats'         => $catalog->stats(),
        ]);
    }
}
