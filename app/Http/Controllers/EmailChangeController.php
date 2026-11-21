<?php

namespace App\Http\Controllers;

use App\Mail\EmailChangeConfirmationMail;
use App\Mail\EmailChangedNoticeMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Ganti email akun lewat konfirmasi: email baru disimpan sebagai pending_email (lihat SettingsController::updateProfile)
 * dan baru berlaku setelah pemilik akun membuka link bertanda tangan yang dikirim ke alamat baru.
 */
class EmailChangeController extends Controller
{
    public function confirm(Request $request, string $hash): RedirectResponse
    {
        $user    = $request->user();
        $pending = $user->pending_email;

        if (! $request->hasValidRelativeSignature() || ! $pending || ! hash_equals(EmailChangeConfirmationMail::hashFor($pending), $hash)) {
            return redirect()->route('settings.profile')->withErrors([
                'email_change' => 'Link konfirmasi tidak berlaku atau sudah kedaluwarsa. Kirim ulang link dari halaman Profil.',
            ]);
        }

        if (User::where('email', $pending)->whereKeyNot($user->id)->exists()) {
            $user->update(['pending_email' => null]);

            return redirect()->route('settings.profile')->withErrors([
                'email_change' => "Email {$pending} sudah dipakai akun lain, jadi penggantian dibatalkan.",
            ]);
        }

        $oldEmail = $user->email;

        DB::transaction(function () use ($user, $pending, $oldEmail): void {
            $user->update(['email' => $pending, 'pending_email' => null, 'email_verified_at' => now()]);

            Mail::to($oldEmail)->queue(new EmailChangedNoticeMail($user->name, $pending));
        });

        return redirect()->route('settings.profile')->with('status', "Email akun diganti menjadi {$pending}.");
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->pending_email) {
            return redirect()->route('settings.profile');
        }

        Mail::to($user->pending_email)->queue(EmailChangeConfirmationMail::for($user));

        return redirect()->route('settings.profile')->with('status', "Link konfirmasi dikirim ulang ke {$user->pending_email}.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->user()->update(['pending_email' => null]);

        return redirect()->route('settings.profile')->with('status', 'Penggantian email dibatalkan.');
    }
}
