<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalPage;
use App\Support\RichText;
use Illuminate\View\View;

class JournalPageController extends Controller
{
    /** Halaman menu navbar yang tetap bisa dibuka (dengan pesan ramah) walau belum diisi atau diaktifkan. */
    private const FRIENDLY_EMPTY = ['about' => 'About'];

    public function show(Journal $journal, string $slug): View
    {
        $page = JournalPage::where('journal_id', $journal->id)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $page) {
            abort_unless(isset(self::FRIENDLY_EMPTY[$slug]), 404);

            $page = new JournalPage(['slug' => $slug, 'title' => self::FRIENDLY_EMPTY[$slug], 'content' => null]);
        }

        $html = RichText::render($page->content);

        $menu = $journal->pages()->where('is_active', true)->get(['id', 'slug', 'title']);

        return view('public.journal-page', compact('journal', 'page', 'html', 'menu'));
    }
}
