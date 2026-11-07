<?php

namespace App\Support;

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserJournalRole;
use Illuminate\Support\Collection;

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

    /**
     * Daftar pilihan di pemilih peran sidebar. Halaman Author bersifat lintas jurnal (Naskah Saya memuat
     * naskah dari semua jurnal), jadi peran Author di banyak jurnal digabung menjadi satu pilihan.
     * Peran lain tetap satu pilihan per jurnal karena halamannya terikat pada jurnal itu.
     *
     * @param  Collection<int, UserJournalRole>  $assignments
     * @return Collection<int, UserJournalRole>
     */
    public static function switchable(Collection $assignments): Collection
    {
        $author = RoleSlug::Author->value;

        return $assignments
            ->reject(fn (UserJournalRole $a) => $a->role->slug === $author)
            ->concat($assignments->filter(fn (UserJournalRole $a) => $a->role->slug === $author)->sortBy('id')->take(1))
            ->values();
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
