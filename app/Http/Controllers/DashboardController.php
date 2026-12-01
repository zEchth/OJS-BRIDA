<?php

namespace App\Http\Controllers;

use App\Enums\RoleSlug;
use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Tidak ada lagi dasbor per peran: setiap peran dialihkan ke halaman kerja utamanya, tempat kartu ringkasan berada (Author dan Section Editor: Naskah, EIC: Screening, Reviewer: Undangan, Copy Editor: Penugasan, Admin Jurnal: Profil Jurnal, Admin Sistem: Jurnal). Hanya pengguna tanpa peran aktif yang melihat halaman kosong. */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user       = $request->user();
        $assignment = ActiveContext::resolve($user);

        if (! $assignment) {
            return view('dashboard.no-role');
        }

        $request->session()->reflash();

        return match (RoleSlug::from($assignment->role->slug)) {
            RoleSlug::Author        => redirect()->route('submissions.index'),
            RoleSlug::Eic           => redirect()->route('journal.editorial.screening', $assignment->journal),
            RoleSlug::SectionEditor => redirect()->route('journal.editorial.assigned.index', $assignment->journal),
            RoleSlug::JournalAdmin  => redirect()->route('journal.manage.settings.edit', $assignment->journal),
            RoleSlug::SystemAdmin   => redirect()->route('admin.journals.index'),
            RoleSlug::Reviewer      => redirect()->route('journal.review.invitations', $assignment->journal),
            RoleSlug::CopyEditor    => redirect()->route('journal.copyediting.index', $assignment->journal),
        };
    }
}
