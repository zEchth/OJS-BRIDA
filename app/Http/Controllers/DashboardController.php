<?php

namespace App\Http\Controllers;

use App\Services\DashboardData;
use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Hanya Reviewer dan Copy Editor yang punya dasbor. Peran lain dialihkan ke halaman kerja utamanya, tempat kartu ringkasan berada (Author dan Section Editor: Naskah, EIC: Screening, Admin Jurnal: Atur Jurnal, Admin Sistem: Jurnal). */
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

        if ($assignment->role->slug === 'system_admin') {
            return redirect()->route('admin.journals.index');
        }

        [$view, $data] = (new DashboardData($user, $assignment))->build();

        return view($view, $data);
    }
}
