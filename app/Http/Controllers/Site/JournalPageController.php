<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalPage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JournalPageController extends Controller
{
    public function show(Journal $journal, string $slug): View
    {
        $page = JournalPage::where('journal_id', $journal->id)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        // Markdown dirender aman: HTML mentah dibuang, tautan berbahaya (javascript:) ditolak
        $html = Str::markdown((string) $page->content, [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $menu = $journal->pages()->where('is_active', true)->get(['id', 'slug', 'title']);

        return view('public.journal-page', compact('journal', 'page', 'html', 'menu'));
    }
}
