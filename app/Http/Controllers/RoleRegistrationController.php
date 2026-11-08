<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Role;
use App\Models\UserJournalRole;
use App\Services\RoleAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleRegistrationController extends Controller
{
    /** Peran yang boleh didaftarkan sendiri oleh pengguna. */
    private const SELF_REGISTER = ['author', 'reviewer'];

    public function __construct(private RoleAssignmentService $roles) {}

    public function index(Request $request): View
    {
        $mine = $request->user()
            ->journalRoles()
            ->with(['role', 'journal'])
            ->orderByDesc('assigned_at')
            ->get();

        $journals = Journal::active()->orderBy('name')->get(['id', 'name']);

        return view('settings.roles', compact('mine', 'journals'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'journal_id' => ['required', Rule::exists('journals', 'id')->where('status', Journal::STATUS_ACTIVE)],
            'role'       => ['required', Rule::in(self::SELF_REGISTER)],
        ]);

        $user    = $request->user();
        $journal = Journal::findOrFail($data['journal_id']);
        $role    = Role::where('slug', $data['role'])->firstOrFail();

        $existing = UserJournalRole::where([
            'user_id'    => $user->id,
            'journal_id' => $journal->id,
            'role_id'    => $role->id,
        ])->first();

        if ($existing) {
            $message = match ($existing->status) {
                'active'  => "Anda sudah terdaftar sebagai {$role->name} di jurnal ini.",
                'pending' => "Permintaan Anda sebagai {$role->name} di jurnal ini masih menunggu persetujuan Admin Jurnal.",
                default   => "Peran {$role->name} Anda di jurnal ini sedang dinonaktifkan. Hubungi Admin Jurnal untuk mengaktifkannya kembali.",
            };

            return back()->withInput()->withErrors(['role' => $message]);
        }

        // Author langsung aktif bila jurnal membuka pendaftaran mandiri. Reviewer selalu perlu persetujuan.
        $active = $role->slug === 'author' && $journal->allow_author_self_register;

        $registration = UserJournalRole::create([
            'user_id'     => $user->id,
            'journal_id'  => $journal->id,
            'role_id'     => $role->id,
            'status'      => $active ? 'active' : 'pending',
            'assigned_by' => null, // NULL = pengguna mendaftar sendiri
        ]);

        if (! $active) {
            $this->roles->notifyRequested($registration);
        }

        $message = $active
            ? "Anda kini terdaftar sebagai {$role->name} di {$journal->name}."
            : "Permintaan sebagai {$role->name} di {$journal->name} telah dikirim. Menunggu persetujuan Admin Jurnal.";

        return redirect()->route('settings.roles')->with('status', $message);
    }
}
