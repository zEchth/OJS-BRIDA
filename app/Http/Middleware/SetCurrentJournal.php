<?php

namespace App\Http\Middleware;

use App\Models\Journal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentJournal
{
    /**
     * Pemakaian di route:
     *   'journal'      = hanya jurnal aktif (halaman publik, area editorial)
     *   'journal:any'  = jurnal berstatus apa pun (area Admin Jurnal, agar jurnal baru bisa dikonfigurasi)
     */
    public function handle(Request $request, Closure $next, string $mode = 'active'): Response
    {
        $journal = $request->route('journal');

        // Bila binding belum diproses, parameter masih berupa string slug
        if (is_string($journal)) {
            $journal = Journal::where('slug', $journal)->firstOrFail();
        }

        abort_unless($journal instanceof Journal, 404);
        abort_unless($mode === 'any' || $journal->isActive(), 404);

        app()->instance('current_journal', $journal);
        URL::defaults(['journal' => $journal->slug]);
        View::share('currentJournal', $journal);

        return $next($request);
    }
}
