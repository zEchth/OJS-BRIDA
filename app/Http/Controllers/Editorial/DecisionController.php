<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Menunggu Keputusan: naskah `awaiting_decision` di jurnal URL yang menunggu keputusan EIC, kecuali naskah yang ditulis EIC itu sendiri. */
class DecisionController extends Controller
{
    public function index(Request $request, Journal $journal): View
    {
        $search  = trim((string) $request->query('q'));
        $overdue = $request->boolean('terlambat');
        $section = $journal->sections()->whereKey((int) $request->query('seksi'))->first();

        $submissions = $journal->submissions()
            ->reorder()
            ->awaitingDecision()
            ->notWrittenBy($request->user())
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->when($section, fn ($query) => $query->where('section_id', $section->id))
            ->when($overdue, fn ($query) => $query->where('due_at', '<', now()))
            ->with([
                'author:id,name', 'section:id,name', 'manuscriptType:id,name', 'sectionEditor:id,name',
                'recommendations' => fn ($query) => $query->latest('id'),
            ])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.decisions', [
            'journal'     => $journal,
            'submissions' => $submissions,
            'search'      => $search,
            'overdue'     => $overdue,
            'section'     => $section,
            'sections'    => $journal->sections()->pluck('name', 'id')->all(),
        ]);
    }
}
