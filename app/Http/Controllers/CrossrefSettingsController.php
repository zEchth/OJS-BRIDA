<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrossrefSettingsRequest;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pengaturan Crossref jurnal untuk Admin Jurnal dan Admin Sistem (tab Crossref & DOI di Profil Jurnal). Kolom ditulis satu per satu
 * (bukan mass assignment) dan kata sandi tidak pernah dikirim ke tampilan.
 */
class CrossrefSettingsController extends Controller
{
    public function edit(Journal $journal): View
    {
        return view('manage.crossref', [
            'journal'     => $journal,
            'hasPassword' => filled($journal->crossref_password),
        ]);
    }

    public function update(CrossrefSettingsRequest $request, Journal $journal): RedirectResponse
    {
        $data = $request->validated();

        $journal->doi_prefix        = filled($data['doi_prefix'] ?? null) ? $data['doi_prefix'] : null;
        $journal->crossref_username = filled($data['crossref_username'] ?? null) ? trim($data['crossref_username']) : null;
        $journal->crossref_mode     = $data['crossref_mode'];

        if ($request->boolean('clear_password')) {
            $journal->crossref_password = null;
        } elseif (filled($data['crossref_password'] ?? null)) {
            $journal->crossref_password = $data['crossref_password'];
        }

        $journal->save();

        return redirect()->route('journal.manage.crossref.edit', $journal)->with('status', 'Pengaturan Crossref disimpan.');
    }
}
