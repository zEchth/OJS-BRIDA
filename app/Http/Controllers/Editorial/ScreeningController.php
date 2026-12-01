<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\EditorialDecision;
use App\Models\Journal;
use App\Support\EicScreeningStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Antrean Screening: naskah `submitted` di jurnal URL yang menunggu keputusan EIC. */
class ScreeningController extends Controller
{
    public function index(Request $request, Journal $journal): View
    {
        $search  = trim((string) $request->query('q'));
        $overdue = $request->boolean('terlambat');
        $section = $journal->sections()->whereKey((int) $request->query('seksi'))->first();

        $submissions = $journal->submissions()
            ->reorder()
            ->where('status', SubmissionStatus::Submitted->value)
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->when($section, fn ($query) => $query->where('section_id', $section->id))
            ->when($overdue, fn ($query) => $query->where('due_at', '<', now()))
            ->with(['author:id,name', 'section:id,name', 'manuscriptType:id,name'])
            ->withExists(['editorialDecisions as was_returned' => fn ($query) => $query->where('decision', EditorialDecision::RETURN_FOR_FIX)])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        // Naskah yang menunggu author tidak bertenggat, jadi tidak ikut saat disaring "Terlambat"
        $returned = $overdue ? collect() : $journal->submissions()
            ->reorder()
            ->where('status', SubmissionStatus::ReturnedForFix->value)
            ->when($search !== '', fn ($query) => $query->matchingSearch($search))
            ->when($section, fn ($query) => $query->where('section_id', $section->id))
            ->with(['author:id,name', 'section:id,name'])
            ->withMax(['editorialDecisions as returned_at' => fn ($query) => $query->where('decision', EditorialDecision::RETURN_FOR_FIX)], 'decided_at')
            ->orderBy('returned_at')
            ->orderBy('id')
            ->get();

        return view('editorial.screening', [
            'returned'    => $returned,
            'journal'     => $journal,
            'stats'       => EicScreeningStats::for($request->user(), $journal),
            'submissions' => $submissions,
            'search'      => $search,
            'overdue'     => $overdue,
            'section'     => $section,
            'sections'    => $journal->sections()->pluck('name', 'id')->all(),
        ]);
    }
}
