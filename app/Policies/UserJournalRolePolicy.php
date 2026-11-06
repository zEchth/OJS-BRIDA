<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\User;
use App\Models\UserJournalRole;

/**
 * Aturan pengelolaan penugasan peran di area Kelola jurnal (halaman Anggota).
 *
 * Otorisasi memakai jurnal milik penugasan + semua peran aktif pengguna,
 * tidak pernah peran aktif di sesi (sesi hanya untuk tampilan).
 */
class UserJournalRolePolicy
{
    /**
     * Peran yang boleh dikelola dari halaman Anggota.
     * Admin Jurnal dan Admin Sistem hanya bisa ditetapkan oleh Admin Sistem lewat area Admin.
     */
    public const MANAGEABLE = [
        RoleSlug::Eic,
        RoleSlug::SectionEditor,
        RoleSlug::CopyEditor,
        RoleSlug::Reviewer,
        RoleSlug::Author,
    ];

    /** Menyetujui, menolak, mengaktifkan/menonaktifkan, atau menghapus sebuah penugasan. */
    public function manage(User $user, UserJournalRole $assignment): bool
    {
        $assignment->loadMissing(['role', 'journal']);

        if (! in_array(RoleSlug::tryFrom($assignment->role->slug), self::MANAGEABLE, true)) {
            return false;
        }

        return $user->hasAnyRole([RoleSlug::JournalAdmin, RoleSlug::SystemAdmin], $assignment->journal);
    }

    /** @return list<string> */
    public static function manageableSlugs(): array
    {
        return array_map(fn (RoleSlug $role): string => $role->value, self::MANAGEABLE);
    }
}
