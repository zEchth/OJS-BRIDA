<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementController extends Controller
{
    public function index(Journal $journal): View
    {
        $announcements = $journal->announcements()->visible()->latestFirst()->paginate(10);

        return view('public.announcements', compact('journal', 'announcements'));
    }

    public function show(Journal $journal, Announcement $announcement): View
    {
        abort_unless($announcement->isVisible(), 404);

        return view('public.announcement', [
            'journal'      => $journal,
            'announcement' => $announcement,
            'html'         => RichText::render($announcement->content),
        ]);
    }

    public function cover(Request $request, Journal $journal, Announcement $announcement): Response
    {
        abort_unless($announcement->isVisible() && $announcement->cover_image, 404);

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($announcement->cover_image), 404);

        $response = $disk->response($announcement->cover_image, null, ['Cache-Control' => 'public, max-age=86400']);
        $response->setEtag(md5($announcement->cover_image));
        $response->isNotModified($request);

        return $response;
    }
}
