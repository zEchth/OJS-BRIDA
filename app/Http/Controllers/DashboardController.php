<?php

namespace App\Http\Controllers;

use App\Services\DashboardData;
use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Author, EIC, Section Editor, dan Admin Jurnal tidak punya dasbor: ringkasannya ada di halaman Naskah (Author, Section Editor), Screening (EIC), dan Atur Jurnal (Admin Jurnal). */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user       = $request->user();
        $assignment = ActiveContext::resolve($user);

        if (! $assignment) {
            return view('dashboard.no-role');
        }

        if ($assignment->role->slug === 'author') {
            return redirect()->route('submissions.index');
        }

        if ($assignment->role->slug === 'eic') {
            return redirect()->route('journal.editorial.screening', $assignment->journal);
        }

        if ($assignment->role->slug === 'section_editor') {
            return redirect()->route('journal.editorial.assigned.index', $assignment->journal);
        }

        if ($assignment->role->slug === 'journal_admin') {
            return redirect()->route('journal.manage.settings.edit', $assignment->journal);
        }

        [$view, $data] = (new DashboardData($user, $assignment))->build();

        return view($view, $data);
    }
}
