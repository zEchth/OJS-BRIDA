<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleAssignmentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Saran pengguna untuk kolom email Tambah staf: akun aktif dan sudah terverifikasi (syarat diberi peran),
     * dicari lewat nama atau email, paling banyak 10. Kata kunci kosong mengembalikan pengguna pertama menurut nama.
     */
    public function suggest(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q'));
        $like   = '%'.addcslashes($search, '%_\\').'%';

        return response()->json(
            User::query()
                ->where('is_active', true)
                ->whereNotNull('email_verified_at')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like)))
                ->orderBy('name')
                ->limit(10)
                ->get(['name', 'email'])
        );
    }

    public function index(Request $request): View
    {
        $query = User::query()->with(['journalRoles.role', 'journalRoles.journal']);

        if ($request->filled('q')) {
            $like = '%'.addcslashes(trim((string) $request->query('q')), '%_\\').'%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('affiliation', 'like', $like));
        }

        if ($request->filled('role')) {
            $query->whereHas('journalRoles.role', fn ($q) => $q->where('slug', $request->query('role')));
        }

        if ($request->filled('journal')) {
            $query->whereHas('journalRoles', fn ($q) => $q->where('journal_id', (int) $request->query('journal')));
        }

        if ($request->query('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'inactive') {
            $query->where('is_active', false);
        }

        if ($request->boolean('pending')) {
            $query->whereHas('journalRoles', fn ($q) => $q->where('status', 'pending'));
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        $roleOptions    = Role::orderBy('id')->pluck('name', 'slug')->all();
        $journalOptions = Journal::orderBy('name')->pluck('name', 'id')->all();

        return view('admin.users.index', compact('users', 'roleOptions', 'journalOptions'));
    }

    public function store(Request $request, RoleAssignmentService $assignments): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'max:255', 'unique:users,email'],
            'affiliation' => ['nullable', 'string', 'max:255'],
            'role'        => ['nullable', Rule::exists('roles', 'slug')],
            'journal_id'  => ['nullable', Rule::exists('journals', 'id')],
        ]);

        try {
            $user = DB::transaction(function () use ($data, $request, $assignments) {
                // Password acak: pengguna membuat sendiri lewat tautan di email
                $user = User::create([
                    'name'              => $data['name'],
                    'email'             => $data['email'],
                    'affiliation'       => $data['affiliation'] ?? null,
                    'password'          => Str::random(40),
                    'email_verified_at' => now(),
                ]);

                if (! empty($data['role'])) {
                    $assignments->assign(
                        $user,
                        Role::where('slug', $data['role'])->firstOrFail(),
                        ! empty($data['journal_id']) ? Journal::findOrFail($data['journal_id']) : null,
                        $request->user()
                    );
                }

                return $user;
            });
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['role' => $e->getMessage()]);
        }

        Password::sendResetLink(['email' => $user->email]);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', "Pengguna dibuat. Tautan untuk membuat password telah dikirim ke {$user->email}.");
    }

    public function show(Request $request, User $user, RoleAssignmentService $roleService): View
    {
        $assignments = $user->journalRoles()->with(['role', 'journal'])->orderBy('role_id')->get();

        return view('admin.users.show', [
            'user'        => $user,
            'assignments' => $assignments,
            // Alasan kontrol dikunci (mis. akun atau peran Admin Sistem sendiri); null = boleh. Guard tetap berlaku saat simpan.
            'accountLock'    => $user->is_active ? $roleService->accountDeactivationBlocker($user, $request->user()) : null,
            'roleLocks'      => $assignments->mapWithKeys(fn ($assignment) => [$assignment->id => $roleService->systemAdminRoleBlocker($assignment, $request->user())]),
            'roleOptions'    => Role::orderBy('id')->pluck('name', 'slug')->all(),
            'journalOptions' => Journal::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function update(Request $request, User $user, RoleAssignmentService $assignments): RedirectResponse
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'affiliation' => ['nullable', 'string', 'max:255'],
            'is_active'   => ['boolean'],
        ]);

        try {
            $assignments->updateAccount($user, $data, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['is_active' => $e->getMessage()]);
        }

        return redirect()->route('admin.users.show', $user)->with('status', 'Data pengguna diperbarui.');
    }

    public function sendResetLink(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', "Tautan atur ulang password dikirim ke {$user->email}.")
            : back()->withErrors(['general' => __($status)]);
    }
}
