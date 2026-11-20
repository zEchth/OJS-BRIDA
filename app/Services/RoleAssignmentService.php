<?php

// RoleAssignmentService.php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Models\UserNotification;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoleAssignmentService
{
    /**
     * Menetapkan peran kepada pengguna (langsung aktif).
     * Bila penugasan sudah ada tetapi pending/nonaktif, penugasan itu diaktifkan.
     *
     * @throws DomainException bila aturan dilanggar (pesan siap ditampilkan)
     */
    public function assign(User $user, Role $role, ?Journal $journal, User $by): UserJournalRole
    {
        if ($role->scope === 'system' && $journal !== null) {
            throw new DomainException('Peran Admin Sistem berlaku global dan tidak terikat jurnal.');
        }

        if ($role->scope !== 'system' && $journal === null) {
            throw new DomainException("Peran {$role->name} harus dikaitkan dengan sebuah jurnal.");
        }

        if (! $user->is_active) {
            throw new DomainException('Akun pengguna ini dinonaktifkan. Aktifkan akunnya terlebih dahulu.');
        }

        $label = $role->name.($journal ? ' di '.$journal->name : '');

        $existing = UserJournalRole::where([
            'user_id'    => $user->id,
            'journal_id' => $journal?->id,
            'role_id'    => $role->id,
        ])->first();

        if ($existing) {
            if ($existing->status === 'active') {
                throw new DomainException("{$user->name} sudah memiliki peran {$label}.");
            }

            $existing->update(['status' => 'active', 'assigned_by' => $by->id, 'assigned_at' => now()]);
            $this->notify($user, 'role_approved', 'Peran diaktifkan', "Peran {$label} Anda telah diaktifkan.");

            return $existing;
        }

        $assignment = UserJournalRole::create([
            'user_id'     => $user->id,
            'journal_id'  => $journal?->id,
            'role_id'     => $role->id,
            'status'      => 'active',
            'assigned_by' => $by->id,
        ]);

        $this->notify($user, 'role_assigned', 'Peran ditetapkan', "Anda ditetapkan sebagai {$label}.");

        return $assignment;
    }

    /** Permintaan peran baru (pending): ke semua Admin Jurnal aktif jurnalnya. */
    public function notifyRequested(UserJournalRole $request): void
    {
        $request->loadMissing(['user', 'role', 'journal']);

        $admins = User::query()
            ->where('is_active', true)
            ->whereHas('journalRoles', fn ($query) => $query
                ->where('journal_id', $request->journal_id)
                ->where('status', 'active')
                ->whereHas('role', fn ($role) => $role->where('slug', RoleSlug::JournalAdmin->value)))
            ->get();

        foreach ($admins as $admin) {
            UserNotification::create([
                'user_id'    => $admin->id,
                'journal_id' => $request->journal_id,
                'type'       => 'role_requested',
                'title'      => 'Permintaan peran baru',
                'message'    => "{$request->user->name} meminta peran {$request->role->name} di {$request->journal->name}. Setujui atau tolak di menu Pengguna dan Peran.",
            ]);
        }
    }

    /** Menyetujui permintaan peran yang pending. */
    public function approve(UserJournalRole $assignment, User $by): void
    {
        $assignment->loadMissing(['user', 'role', 'journal']);

        if ($assignment->status !== 'pending') {
            throw new DomainException('Permintaan ini tidak lagi menunggu persetujuan.');
        }

        $assignment->update(['status' => 'active', 'assigned_by' => $by->id, 'assigned_at' => now()]);

        $this->notify($assignment->user, 'role_approved', 'Permintaan peran disetujui',
            'Permintaan Anda sebagai '.$this->label($assignment).' telah disetujui.');
    }

    /** Menolak permintaan peran (baris dihapus agar pengguna dapat mengajukan lagi). */
    public function reject(UserJournalRole $assignment, User $by): void
    {
        $assignment->loadMissing(['user', 'role', 'journal']);

        if ($assignment->status !== 'pending') {
            throw new DomainException('Permintaan ini tidak lagi menunggu persetujuan.');
        }

        $label = $this->label($assignment);
        $user  = $assignment->user;

        $assignment->delete();

        $this->notify($user, 'role_rejected', 'Permintaan peran ditolak',
            "Permintaan Anda sebagai {$label} belum dapat disetujui.");
    }

    /**
     * Mengaktifkan atau menonaktifkan penugasan (bukan yang pending).
     *
     * @throws DomainException bila penonaktifan melanggar aturan Admin Sistem
     */
    public function setActive(UserJournalRole $assignment, bool $active, User $by): void
    {
        $assignment->loadMissing(['role', 'journal']);

        if ($assignment->status === 'pending') {
            throw new DomainException('Setujui atau tolak permintaan ini terlebih dahulu.');
        }

        if ($active) {
            $assignment->update(['status' => 'active']);

            return;
        }

        DB::transaction(function () use ($assignment, $by) {
            $this->guardSystemAdmin($assignment, $by);

            $assignment->update(['status' => 'inactive']);
        });
    }

    /**
     * Menghapus penugasan.
     *
     * @throws DomainException bila penghapusan melanggar aturan Admin Sistem
     */
    public function remove(UserJournalRole $assignment, User $by): void
    {
        $assignment->loadMissing(['role', 'journal']);

        DB::transaction(function () use ($assignment, $by) {
            $this->guardSystemAdmin($assignment, $by);

            $assignment->delete();
        });
    }

    /**
     * Memperbarui data akun. Bila akun dinonaktifkan, aturan Admin Sistem dicek di dalam
     * transaksi yang sama dengan penyimpanan agar dua penonaktifan bersamaan diproses berurutan.
     *
     * @param  array{name: string, email: string, affiliation: ?string, is_active: bool}  $data
     *
     * @throws DomainException bila akun tidak boleh dinonaktifkan
     */
    public function updateAccount(User $user, array $data, User $by): void
    {
        DB::transaction(function () use ($user, $data, $by) {
            if ($user->is_active && ! $data['is_active']) {
                $this->guardAccountDeactivation($user, $by);
            }

            $user->update($data);
        });
    }

    /**
     * Alasan akun ini tidak boleh dinonaktifkan oleh $by, atau null bila boleh. Untuk menonaktifkan kontrol di tampilan;
     * penyimpanan tetap diperiksa ulang oleh guard di dalam transaksi berkunci.
     */
    public function accountDeactivationBlocker(User $user, User $by): ?string
    {
        return $this->accountBlocker($user, $by, fn () => $this->activeSystemAdmins(lock: false));
    }

    /** Alasan penugasan ini tidak boleh dinonaktifkan atau dihapus oleh $by, atau null bila boleh (lihat accountDeactivationBlocker). */
    public function systemAdminRoleBlocker(UserJournalRole $assignment, User $by): ?string
    {
        $assignment->loadMissing('role');

        return $this->roleBlocker($assignment, $by, fn () => $this->activeSystemAdmins(lock: false));
    }

    private function guardAccountDeactivation(User $user, User $by): void
    {
        if ($reason = $this->accountBlocker($user, $by, fn () => $this->activeSystemAdmins(lock: true))) {
            throw new DomainException($reason);
        }
    }

    private function guardSystemAdmin(UserJournalRole $assignment, User $by): void
    {
        if ($reason = $this->roleBlocker($assignment, $by, fn () => $this->activeSystemAdmins(lock: true))) {
            throw new DomainException($reason);
        }
    }

    /** @param  callable(): Collection<int, object{id: int, user_id: int}>  $activeAdmins */
    private function accountBlocker(User $user, User $by, callable $activeAdmins): ?string
    {
        if ($user->id === $by->id) {
            return 'Anda tidak dapat menonaktifkan akun Anda sendiri.';
        }

        $admins = $activeAdmins();

        if ($admins->contains('user_id', $user->id) && $admins->pluck('user_id')->unique()->count() <= 1) {
            return 'Harus tersisa minimal satu Admin Sistem aktif.';
        }

        return null;
    }

    /** @param  callable(): Collection<int, object{id: int, user_id: int}>  $activeAdmins */
    private function roleBlocker(UserJournalRole $assignment, User $by, callable $activeAdmins): ?string
    {
        if ($assignment->role->slug !== RoleSlug::SystemAdmin->value) {
            return null;
        }

        $admins = $activeAdmins();

        if (! $admins->contains('id', $assignment->id)) {
            return null;
        }

        if ($assignment->user_id === $by->id) {
            return 'Anda tidak dapat mencabut peran Admin Sistem milik Anda sendiri.';
        }

        if ($admins->pluck('user_id')->unique()->count() <= 1) {
            return 'Harus tersisa minimal satu Admin Sistem aktif.';
        }

        return null;
    }

    /**
     * Mengunci (FOR UPDATE) semua penugasan Admin Sistem aktif milik akun aktif, lalu
     * mengembalikannya. Harus dipanggil di dalam transaksi: operasi lain yang memanggil
     * method ini menunggu sampai transaksi selesai, sehingga hitungannya selalu terbaru.
     * Target penugasan sengaja tidak dikunci terpisah agar urutan kunci sama dan tidak deadlock.
     *
     * Tampilan memanggilnya tanpa kunci (lock: false) hanya untuk menonaktifkan tombol.
     *
     * @return Collection<int, object{id: int, user_id: int}>
     */
    private function activeSystemAdmins(bool $lock): Collection
    {
        return DB::table('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->join('users as u', 'u.id', '=', 'ujr.user_id')
            ->where('r.slug', RoleSlug::SystemAdmin->value)
            ->where('ujr.status', 'active')
            ->where('u.is_active', true)
            ->orderBy('ujr.id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['ujr.id', 'ujr.user_id']);
    }

    private function label(UserJournalRole $assignment): string
    {
        return $assignment->role->name.($assignment->journal ? ' di '.$assignment->journal->name : '');
    }

    private function notify(User $user, string $type, string $title, string $message): void
    {
        UserNotification::create([
            'user_id' => $user->id,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
        ]);
    }
}
