<?php

namespace App\Http\Controllers\Manage;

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
use Illuminate\View\View;

class MemberController extends Controller
{
    /**
     * Peran yang boleh dikelola Admin Jurnal.
     * Admin Jurnal dan Admin Sistem hanya bisa ditetapkan oleh Admin Sistem.
     */
    private const MANAGEABLE = ['eic', 'section_editor', 'copy_editor', 'reviewer', 'author'];

    public function __construct(private readonly RoleAssignmentService $service) {}

    public function index(Request $request, Journal $journal): View
    {
        $query = UserJournalRole::with(['user', 'role'])->where('journal_id', $journal->id);

        if ($request->filled('q')) {
            $like = '%'.addcslashes(trim((string) $request->query('q')), '%_\\').'%';

            $query->whereHas('user', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('affiliation', 'like', $like)));
        }

        if ($request->filled('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $request->query('role')));
        }

        if (in_array($request->query('status'), ['pending', 'active', 'inactive'], true)) {
            $query->where('status', $request->query('status'));
        }

        // Permintaan yang menunggu persetujuan selalu di paling atas
        $members = $query
            ->orderByRaw("FIELD(status, 'pending', 'active', 'inactive')")
            ->orderByDesc('assigned_at')
            ->paginate(15)
            ->withQueryString();

        return view('manage.members', [
            'journal'      => $journal,
            'members'      => $members,
            'pendingCount' => UserJournalRole::where('journal_id', $journal->id)->where('status', 'pending')->count(),
            'filterRoles'  => Role::where('scope', 'journal')->orderBy('id')->pluck('name', 'slug')->all(),
            'addRoles'     => Role::whereIn('slug', self::MANAGEABLE)->orderBy('id')->pluck('name', 'slug')->all(),
            'manageable'   => self::MANAGEABLE,
        ]);
    }

    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role'  => ['required', Rule::in(self::MANAGEABLE)],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return back()->withInput()->withErrors([
                'email' => 'Pengguna dengan email tersebut belum terdaftar. Minta pengguna mendaftar akun terlebih dahulu, atau hubungi Admin Sistem.',
            ]);
        }

        return $this->attempt(
            fn () => $this->service->assign(
                $user,
                Role::where('slug', $data['role'])->firstOrFail(),
                $journal,
                $request->user()
            ),
            "{$user->name} ditambahkan ke jurnal ini."
        );
    }

    public function approve(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        $this->authorizeAssignment($journal, $assignment);

        return $this->attempt(
            fn () => $this->service->approve($assignment, $request->user()),
            'Permintaan peran disetujui.',
            'general'
        );
    }

    public function reject(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        $this->authorizeAssignment($journal, $assignment);

        return $this->attempt(
            fn () => $this->service->reject($assignment, $request->user()),
            'Permintaan peran ditolak.',
            'general'
        );
    }

    public function toggle(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        $this->authorizeAssignment($journal, $assignment);

        $activate = $assignment->status !== 'active';

        return $this->attempt(
            fn () => $this->service->setActive($assignment, $activate, $request->user()),
            $activate ? 'Peran diaktifkan.' : 'Peran dinonaktifkan.',
            'general'
        );
    }

    public function destroy(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        $this->authorizeAssignment($journal, $assignment);

        return $this->attempt(
            fn () => $this->service->remove($assignment, $request->user()),
            'Peran dihapus.',
            'general'
        );
    }

    /** Penugasan harus milik jurnal ini dan berperan yang boleh dikelola Admin Jurnal. */
    private function authorizeAssignment(Journal $journal, UserJournalRole $assignment): void
    {
        $assignment->loadMissing('role');

        abort_unless(
            $assignment->journal_id === $journal->id && in_array($assignment->role->slug, self::MANAGEABLE, true),
            403
        );
    }

    private function attempt(callable $action, string $success, string $errorKey = 'role'): RedirectResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return back()->withInput()->withErrors([$errorKey => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}