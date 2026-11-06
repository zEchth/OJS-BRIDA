<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Journal::active()
            ->where('is_featured', true)
            ->orderBy('name')
            ->limit(3)
            ->get();

        $journals = Journal::active()->orderBy('name')->get();

        // Artikel terbit terbaru (data berasal dari naskah berstatus "published")
        $articles = DB::table('submissions as s')
            ->join('journals as j', 'j.id', '=', 's.journal_id')
            ->leftJoin('article_metadata as m', 'm.submission_id', '=', 's.id')
            ->leftJoin('issue_articles as ia', 'ia.submission_id', '=', 's.id')
            ->leftJoin('issues as i', 'i.id', '=', 'ia.issue_id')
            ->where('s.status', 'published')
            ->where('j.status', Journal::STATUS_ACTIVE)
            ->orderByDesc('s.published_at')
            ->limit(5)
            ->get([
                's.id', 's.title', 's.abstract', 's.published_at',
                'j.name as journal_name', 'j.slug as journal_slug', 'j.publisher',
                'm.doi',
                'i.volume', 'i.number', 'i.year',
            ]);

        return view('public.home', compact('featured', 'journals', 'articles'));
    }
}