<?php

namespace App\Http\Controllers;

use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function profile(Request $request): View
    {
        return view('settings.profile', [
            'user'      => $request->user(),
            'countries' => Countries::all(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'affiliation' => ['nullable', 'string', 'max:255'],
            'country'     => ['nullable', Rule::in(array_keys(Countries::all()))],
            'orcid'       => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'interests'   => ['nullable', 'string', 'max:1000'],
            'bio'         => ['nullable', 'string', 'max:2000'],
        ]);

        $request->user()->update($data);

        return redirect()->route('settings.profile')->with('status', 'Profil berhasil diperbarui.');
    }

    public function password(): View
    {
        return view('settings.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ]);

        // Cast "hashed" pada model User meng-hash password otomatis
        $request->user()->update(['password' => $request->input('password')]);

        return redirect()->route('settings.password')->with('status', 'Password berhasil diperbarui.');
    }
}