<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\EditorialMember;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class EditorialTeamController extends Controller
{
    public function show(Journal $journal): View
    {
        $roles = $journal->editorialRoles()->with('members')->get()->filter(fn ($role) => $role->members->isNotEmpty());

        $intro = $journal->pages()->where('slug', 'editorial-board')->where('is_active', true)->first();

        return view('public.editorial-team', [
            'journal' => $journal,
            'roles'   => $roles,
            'intro'   => RichText::render($intro?->content),
        ]);
    }

    public function photo(Request $request, Journal $journal, EditorialMember $editorialMember): Response
    {
        abort_unless($editorialMember->photo_path, 404);

        $disk = Storage::disk(JournalTemplate::DISK);
        abort_unless($disk->exists($editorialMember->photo_path), 404);

        $response = $disk->response($editorialMember->photo_path, null, ['Cache-Control' => 'public, max-age=86400']);
        $response->setEtag(md5($editorialMember->photo_path));
        $response->isNotModified($request);

        return $response;
    }
}
