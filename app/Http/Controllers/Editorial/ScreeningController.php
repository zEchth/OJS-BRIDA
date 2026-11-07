<?php

namespace App\Http\Controllers\Editorial;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Journal;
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
            ->when($search !== '', function ($query) use ($search) {
                $idMatch = preg_match('/^(?:BR-)?(\d+)$/i', $search, $matches) ? (int) $matches[1] : null;

                $query->where(function ($query) use ($search, $idMatch) {
                    $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%');

                    if ($idMatch !== null) {
                        $query->orWhere('id', $idMatch);
                    }
                });
            })
            ->when($section, fn ($query) => $query->where('section_id', $section->id))
            ->when($overdue, fn ($query) => $query->where('due_at', '<', now()))
            ->with(['author:id,name', 'section:id,name', 'manuscriptType:id,name'])
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('editorial.screening', [
            'journal'     => $journal,
            'submissions' => $submissions,
            'search'      => $search,
            'overdue'     => $overdue,
            'section'     => $section,
            'sections'    => $journal->sections()->pluck('name', 'id')->all(),
        ]);
    }
}
