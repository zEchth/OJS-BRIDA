<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Pemakaian di route: ->middleware(['auth', 'active'])
     *
     * Akun yang dinonaktifkan Admin Sistem saat sedang login (termasuk login lewat cookie
     * "ingat saya") langsung dikeluarkan: sesi dihapus, token CSRF dibuat ulang, lalu
     * diarahkan ke halaman login dengan pesan. Tamu dan pengguna aktif diteruskan tanpa perubahan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->is_active) {
            return $next($request);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => 'Akun Anda telah dinonaktifkan. Hubungi Admin Sistem bila ini keliru.',
        ]);
    }
}
