<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SitePage;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['privacyPolicy' => SitePage::activePrivacyPolicy()]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Persetujuan Kebijakan Privasi hanya diminta setelah kebijakannya diaktifkan Admin Sistem
        $privacyPolicy = SitePage::activePrivacyPolicy();

        $data = $request->validate(
            [
                'name'        => ['required', 'string', 'max:100'],
                'email'       => ['required', 'email', 'max:255', 'unique:users,email'],
                'affiliation' => ['nullable', 'string', 'max:255'],
                'password'    => ['required', 'confirmed', Password::min(8)],
            ] + ($privacyPolicy !== null ? ['privacy' => ['accepted']] : []),
            ['privacy.accepted' => 'Setujui Kebijakan Privasi untuk membuat akun.']
        );

        unset($data['privacy']);

        $user = User::create($data + ['privacy_accepted_at' => $privacyPolicy !== null ? now() : null]); // password di-hash otomatis oleh cast "hashed"

        // Mengirim tautan verifikasi email (listener bawaan SendEmailVerificationNotification)
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Akun berhasil dibuat. Buka email Anda dan klik tautan verifikasi untuk mulai memakai OJS BRIDA.');
    }
}
