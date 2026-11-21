<?php

use App\Http\Middleware\EnsurePrivacyConsent;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetCurrentJournal;
use App\Http\Middleware\ShareActiveContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sesi yang dibuka dengan password lama otomatis keluar setelah password direset atau diganti
        $middleware->authenticateSessions();

        // Hanya terima header Host milik APP_URL (dan subdomainnya); tidak aktif di environment local dan saat tes
        $middleware->trustHosts();

        $middleware->alias([
            'role'    => EnsureRole::class,
            'journal' => SetCurrentJournal::class,
            'context' => ShareActiveContext::class,
            'active'  => EnsureUserIsActive::class,
            'privacy' => EnsurePrivacyConsent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kata sandi Crossref tidak boleh ikut tersimpan di sesi saat validasi gagal
        $exceptions->dontFlash(['crossref_password']);
    })->create();
