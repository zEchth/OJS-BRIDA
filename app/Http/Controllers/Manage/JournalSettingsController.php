<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalSettingsRequest;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JournalSettingsController extends Controller
{
    public function edit(Journal $journal): View
    {
        return view('manage.settings', compact('journal'));
    }

    public function update(JournalSettingsRequest $request, Journal $journal): RedirectResponse
    {
        // validated() hanya berisi kolom yang diizinkan, jadi slug dan status tidak bisa diubah dari sini
        $journal->update($request->validated());

        return redirect()
            ->route('journal.manage.settings.edit', $journal)
            ->with('status', 'Pengaturan jurnal disimpan.');
    }
}
