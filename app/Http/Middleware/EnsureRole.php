<?php

// EnsureRole.php

namespace App\Http\Middleware;

use App\Enums\RoleSlug;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Pemakaian di route: ->middleware('role:eic,section_editor')
     *
     * Lolos bila pengguna punya SALAH SATU peran tersebut (status active) di jurnal URL,
     * atau peran system (Admin Sistem) bila diminta. Peran aktif di sesi sengaja tidak dibaca.
     *
     * Cek is_active di sini dibiarkan sebagai pertahanan berlapis: logout akun nonaktif
     * ditangani middleware `active`, tetapi bila sebuah route lupa memasangnya, `role`
     * tetap menolak (403) sehingga akun nonaktif tidak pernah lolos otorisasi peran.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403);

        $journal = app()->bound('current_journal') ? app('current_journal') : null;
        $allowed = array_map(fn (string $r) => RoleSlug::from($r), $roles);

        abort_unless(
            $user->hasAnyRole($allowed, $journal),
            403,
            'Anda tidak memiliki peran untuk mengakses halaman ini.'
        );

        return $next($request);
    }
}
