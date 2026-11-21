<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Policies\UserJournalRolePolicy;
use App\Services\RoleAssignmentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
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
            'addRoles'     => Role::whereIn('slug', UserJournalRolePolicy::manageableSlugs())->orderBy('id')->pluck('name', 'slug')->all(),
            'manageable'   => UserJournalRolePolicy::manageableSlugs(),
        ]);
    }

    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role'  => ['required', Rule::in(UserJournalRolePolicy::manageableSlugs())],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return back()->withInput()->withErrors([
                'email' => 'Pengguna dengan email tersebut belum terdaftar. Minta pengguna mendaftar akun terlebih dahulu, atau hubungi Admin Sistem.',
            ]);
        }

        // Email yang belum diverifikasi belum terbukti milik orang yang dimaksud (bisa didaftarkan pihak lain)
        if (! $user->hasVerifiedEmail()) {
            return back()->withInput()->withErrors([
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
            "{$user->name} ditambahkan ke jurnal ini."
        );
    }

    public function approve(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        return $this->attempt(
            fn () => $this->service->approve($assignment, $request->user()),
            'Permintaan peran disetujui.',
            'general'
        );
    }

    public function reject(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        return $this->attempt(
            fn () => $this->service->reject($assignment, $request->user()),
            'Permintaan peran ditolak.',
            'general'
        );
    }

    public function toggle(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        $activate = $assignment->status !== 'active';

        return $this->attempt(
            fn () => $this->service->setActive($assignment, $activate, $request->user()),
            $activate ? 'Peran diaktifkan.' : 'Peran dinonaktifkan.',
            'general'
        );
    }

    public function destroy(Request $request, Journal $journal, UserJournalRole $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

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
            return back()->withInput()->withErrors([$errorKey => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}
