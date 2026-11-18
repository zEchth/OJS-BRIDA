<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePrivacyConsent
{
    /**
     * Pemakaian di route: ->middleware(['auth', 'active', 'privacy', ...])
     *
     * Pengguna yang belum menyetujui Kebijakan Privasi yang sedang berlaku (akun lama, atau kebijakan diperbarui
     * dengan permintaan persetujuan ulang) diarahkan ke halaman persetujuan, lalu kembali ke tujuan semula.
     * Selama Kebijakan Privasi belum diaktifkan, semua permintaan diteruskan tanpa perubahan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->needsPrivacyConsent()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Setujui Kebijakan Privasi terlebih dahulu.');
        }

        if ($request->isMethod('GET')) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        return redirect()->route('privacy.consent');
    }
}
