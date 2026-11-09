<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Services\PublicCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Journal::active()
            ->with('currentAccreditation')
            ->where('is_featured', true)
            ->orderBy('name')
            ->limit(3)
            ->get();

        $journals = Journal::active()->with('currentAccreditation')->orderBy('name')->get();

        $articles = app(PublicCatalog::class)->latestArticles(null, 5);

        return view('public.home', compact('featured', 'journals', 'articles'));
    }
}
