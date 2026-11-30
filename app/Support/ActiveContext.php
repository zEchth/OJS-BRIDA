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

    /** Peran yang halaman kerjanya di balik middleware 'journal', sehingga hanya terbuka di jurnal berstatus aktif. */
    private const NEEDS_ACTIVE_JOURNAL = ['eic', 'section_editor', 'copy_editor', 'reviewer'];

    /**
     * Penugasan aktif: dari sesi bila masih valid, kalau tidak pilih berdasarkan prioritas.
     * Mengembalikan null bila pengguna belum punya peran aktif yang halamannya bisa dibuka.
     */
    public static function resolve(User $user): ?UserJournalRole
    {
        $assignments = self::usable($user->activeAssignments());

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
        $author      = RoleSlug::Author->value;
        $assignments = self::usable($assignments);

        return $assignments
            ->reject(fn (UserJournalRole $a) => $a->role->slug === $author)
            ->concat($assignments->filter(fn (UserJournalRole $a) => $a->role->slug === $author)->sortBy('id')->take(1))
            ->values();
    }

    /**
     * Penugasan yang halaman kerjanya bisa dibuka: peran editorial, review, dan copyediting pada jurnal
     * yang tidak aktif (pending_config, archived) dilewati agar pengguna tidak mendarat di 404.
     *
     * @param  Collection<int, UserJournalRole>  $assignments
     * @return Collection<int, UserJournalRole>
     */
    public static function usable(Collection $assignments): Collection
    {
        return $assignments
            ->reject(fn (UserJournalRole $a) => in_array($a->role->slug, self::NEEDS_ACTIVE_JOURNAL, true) && ! $a->journal?->isActive())
            ->values();
    }

    /**
     * Penugasan yang cocok dengan halaman yang sedang dibuka. Peran aktif dipertahankan bila boleh membuka halaman
     * itu; kalau tidak, dipilih penugasan lain yang boleh (peran di jurnal halaman didahulukan dari peran sistem).
     * Bila tidak ada yang cocok, peran aktif tidak berubah.
     *
     * @param  list<RoleSlug>  $roles  peran yang membuka halaman
     * @param  ?Journal  $journal  null untuk halaman lintas jurnal (Author)
     */
    public static function forPage(User $user, ?UserJournalRole $current, array $roles, ?Journal $journal): ?UserJournalRole
    {
        $wanted = array_map(fn (RoleSlug $role) => $role->value, $roles);

        $opensPage = fn (UserJournalRole $a): bool => in_array($a->role->slug, $wanted, true)
            && ($journal === null || $a->journal_id === null || $a->journal_id === $journal->id);

        if ($current !== null && $opensPage($current)) {
            return $current;
        }

        return self::usable($user->activeAssignments())
            ->filter($opensPage)
            ->sortBy(fn (UserJournalRole $a) => [$a->journal_id === null, self::PRIORITY[$a->role->slug] ?? 99])
            ->first() ?? $current;
    }
}
