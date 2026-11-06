<?php
// RoleAssignmentService.php
namespace App\Services;

use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Models\UserJournalRole;
use App\Models\UserNotification;
use DomainException;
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

    /** Mengaktifkan atau menonaktifkan penugasan (bukan yang pending). */
    public function setActive(UserJournalRole $assignment, bool $active, User $by): void
    {
        $assignment->loadMissing(['role', 'journal']);

        if ($assignment->status === 'pending') {
            throw new DomainException('Setujui atau tolak permintaan ini terlebih dahulu.');
        }

        if (! $active) {
            $this->guardSystemAdmin($assignment, $by);
        }

        $assignment->update(['status' => $active ? 'active' : 'inactive']);
    }

    /** Menghapus penugasan. */
    public function remove(UserJournalRole $assignment, User $by): void
    {
        $assignment->loadMissing(['role', 'journal']);

        $this->guardSystemAdmin($assignment, $by);

        $assignment->delete();
    }

    /** Alasan sebuah akun tidak boleh dinonaktifkan, atau null bila boleh. */
    public function deactivationBlocker(User $user, User $by): ?string
    {
        if ($user->id === $by->id) {
            return 'Anda tidak dapat menonaktifkan akun Anda sendiri.';
        }

        $isSystemAdmin = UserJournalRole::where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('slug', 'system_admin'))
            ->exists();

        if ($isSystemAdmin && $this->activeSystemAdminCount() <= 1) {
            return 'Harus tersisa minimal satu Admin Sistem aktif.';
        }

        return null;
    }

    private function guardSystemAdmin(UserJournalRole $assignment, User $by): void
    {
        if ($assignment->role->slug !== 'system_admin' || $assignment->status !== 'active') {
            return;
        }

        if ($assignment->user_id === $by->id) {
            throw new DomainException('Anda tidak dapat mencabut peran Admin Sistem milik Anda sendiri.');
        }

        if ($this->activeSystemAdminCount() <= 1) {
            throw new DomainException('Harus tersisa minimal satu Admin Sistem aktif.');
        }
    }

    private function activeSystemAdminCount(): int
    {
        return DB::table('user_journal_roles as ujr')
            ->join('roles as r', 'r.id', '=', 'ujr.role_id')
            ->join('users as u', 'u.id', '=', 'ujr.user_id')
            ->where('r.slug', 'system_admin')
            ->where('ujr.status', 'active')
            ->where('u.is_active', true)
            ->distinct()
            ->count('ujr.user_id');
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