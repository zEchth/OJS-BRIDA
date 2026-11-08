<?php

namespace App\Http\Controllers;

use App\Services\DashboardData;
use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Author, EIC, dan Section Editor tidak punya dasbor: ringkasannya ada di halaman Naskah (Author, Section Editor) dan Screening (EIC). */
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

        [$view, $data] = (new DashboardData($user, $assignment))->build();

        return view($view, $data);
    }
}
