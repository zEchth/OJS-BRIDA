<?php

namespace App\Http\Controllers;

use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Tidak ada lagi dasbor per peran: setiap peran dialihkan ke halaman kerja utamanya, tempat kartu ringkasan berada (Author dan Section Editor: Naskah, EIC: Screening, Reviewer: Undangan, Copy Editor: Penugasan, Admin Jurnal: Atur Jurnal, Admin Sistem: Jurnal). Hanya pengguna tanpa peran aktif yang melihat halaman kosong. */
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

        if ($assignment->role->slug === 'reviewer') {
            return redirect()->route('journal.review.invitations', $assignment->journal);
        }

        return redirect()->route('journal.copyediting.index', $assignment->journal);
    }
}
