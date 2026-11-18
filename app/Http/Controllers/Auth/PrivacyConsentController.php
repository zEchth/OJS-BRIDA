<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SitePage;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Persetujuan Kebijakan Privasi bagi pengguna yang sudah login tetapi belum menyetujui versi yang berlaku. */
class PrivacyConsentController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $policy = SitePage::activePrivacyPolicy();

        if (! $request->user()->needsPrivacyConsent($policy)) {
            return redirect()->intended(route('dashboard'));
        }

        return view('auth.privacy-consent', [
            'policy'      => $policy,
            'html'        => RichText::render($policy->content),
            'reaccepting' => $request->user()->privacy_accepted_at !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['privacy' => ['accepted']],
            ['privacy.accepted' => 'Centang persetujuan Kebijakan Privasi untuk melanjutkan.']
        );

        $request->user()->forceFill(['privacy_accepted_at' => now()])->save();

        return redirect()->intended(route('dashboard'))->with('status', 'Terima kasih, persetujuan Kebijakan Privasi dicatat.');
    }
}
