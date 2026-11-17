<?php

namespace App\Http\Controllers;

use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
        ]);

        // Hanya boleh memilih penugasan milik sendiri yang berstatus aktif dan halamannya bisa dibuka
        $assignment = ActiveContext::usable($request->user()->activeAssignments())->firstWhere('id', $data['assignment_id']);

        abort_unless($assignment, 403);

        session([ActiveContext::SESSION_KEY => $assignment->id]);

        $label = $assignment->role->name.($assignment->journal ? ' · '.$assignment->journal->name : '');

        return redirect()->route('dashboard')->with('status', "Peran aktif diganti ke {$label}.");
    }
}
