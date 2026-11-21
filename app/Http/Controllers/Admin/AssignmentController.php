<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Services\RoleAssignmentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    public function __construct(private readonly RoleAssignmentService $service) {}

    /** Dari halaman ubah pengguna. */
    public function storeForUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role'       => ['required', Rule::exists('roles', 'slug')],
            'journal_id' => ['nullable', Rule::exists('journals', 'id')],
        ]);

        return $this->attempt(
            fn () => $this->service->assign(
                $user,
                Role::where('slug', $data['role'])->firstOrFail(),
                ! empty($data['journal_id']) ? Journal::findOrFail($data['journal_id']) : null,
                $request->user()
            ),
            'Peran berhasil ditambahkan.'
        );
    }

    /** Dari panel samping Staf jurnal pada daftar jurnal. */
    public function storeForJournal(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role'  => ['required', Rule::exists('roles', 'slug')->where('scope', 'journal')],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return back()->withInput()->with('staff_panel', $request->input('staff_panel'))->withErrors([
                'email' => 'Pengguna dengan email tersebut belum terdaftar. Buat akunnya di menu Pengguna terlebih dahulu.',
            ]);
        }

        // Email yang belum diverifikasi belum terbukti milik orang yang dimaksud (bisa didaftarkan pihak lain)
        if (! $user->hasVerifiedEmail()) {
            return back()->withInput()->with('staff_panel', $request->input('staff_panel'))->withErrors([
                'email' => 'Akun dengan email tersebut belum memverifikasi emailnya. Minta pengguna mengeklik tautan verifikasi di email pendaftaran terlebih dahulu.',
            ]);
        }

        return $this->attempt(
            fn () => $this->service->assign(
                $user,
                Role::where('slug', $data['role'])->firstOrFail(),
                $journal,
                $request->user()
            ),
            "{$user->name} berhasil ditambahkan ke jurnal ini."
        );
    }

    public function approve(Request $request, UserJournalRole $assignment): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->service->approve($assignment, $request->user()),
            'Permintaan peran disetujui.',
            'general'
        );
    }

    public function reject(Request $request, UserJournalRole $assignment): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->service->reject($assignment, $request->user()),
            'Permintaan peran ditolak.',
            'general'
        );
    }

    public function toggle(Request $request, UserJournalRole $assignment): RedirectResponse
    {
        $activate = $assignment->status !== 'active';

        return $this->attempt(
            fn () => $this->service->setActive($assignment, $activate, $request->user()),
            $activate ? 'Peran diaktifkan.' : 'Peran dinonaktifkan.',
            'general'
        );
    }

    public function destroy(Request $request, UserJournalRole $assignment): RedirectResponse
    {
        return $this->attempt(
            fn () => $this->service->remove($assignment, $request->user()),
            'Peran dihapus.',
            'general'
        );
    }

    private function attempt(callable $action, string $success, string $errorKey = 'role'): RedirectResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return back()->withInput()->with('staff_panel', request()->input('staff_panel'))->withErrors([$errorKey => $e->getMessage()]);
        }

        return back()->with('status', $success)->with('staff_panel', request()->input('staff_panel'));
    }
}
