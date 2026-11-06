<?php

namespace App\Support;

use App\Models\Journal;
use App\Models\User;
use App\Models\UserJournalRole;

class ActiveContext
{
    public const SESSION_KEY = 'active_assignment_id';

    /** Urutan peran bawaan saat pengguna belum memilih (angka kecil = prioritas). */
    private const PRIORITY = [
        'system_admin'   => 0,
        'journal_admin'  => 1,
        'eic'            => 2,
        'section_editor' => 3,
        'copy_editor'    => 4,
        'reviewer'       => 5,
        'author'         => 6,
    ];

    /**
     * Penugasan aktif: dari sesi bila masih valid, kalau tidak pilih berdasarkan prioritas.
     * Mengembalikan null bila pengguna belum punya peran aktif.
     */
    public static function resolve(User $user): ?UserJournalRole
    {
        $assignments = $user->activeAssignments();

        $current = $assignments->firstWhere('id', session(self::SESSION_KEY));

        if (! $current) {
            $current = $assignments
                ->sortBy(fn ($a) => self::PRIORITY[$a->role->slug] ?? 99)
                ->first();

            if ($current) {
                session([self::SESSION_KEY => $current->id]);
            } else {
                session()->forget(self::SESSION_KEY);
            }
        }

        return $current;
    }

    /** Penugasan aktif terbaik milik pengguna pada sebuah jurnal, atau null bila tidak punya. */
    public static function forJournal(User $user, Journal $journal): ?UserJournalRole
    {
        return $user->activeAssignments()
            ->filter(fn ($a) => $a->journal_id === $journal->id)
            ->sortBy(fn ($a) => self::PRIORITY[$a->role->slug] ?? 99)
            ->first();
    }
}