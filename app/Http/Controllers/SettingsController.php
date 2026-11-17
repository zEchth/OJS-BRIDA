<?php

namespace App\Http\Controllers;

use App\Models\JournalTemplate;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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
            'photo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max'   => 'Ukuran foto maksimal 5 MB.',
        ], ['photo' => 'foto']);

        unset($data['photo']);

        $user     = $request->user();
        $oldPhoto = $user->photo_path;
        $file     = $request->file('photo');

        if ($file) {
            $data['photo_path'] = $file->storeAs(
                "users/{$user->id}",
                str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()),
                ['disk' => JournalTemplate::DISK],
            ) ?: null;
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }

        $user->update($data);

        if ($oldPhoto && $oldPhoto !== $user->photo_path) {
            Storage::disk(JournalTemplate::DISK)->delete($oldPhoto);
        }

        return redirect()->route('settings.profile')->with('status', 'Profil berhasil diperbarui.');
    }

    /** Foto profil hanya dapat dibuka pemiliknya (cache privat). */
    public function photo(Request $request): Response
    {
        $path = $request->user()->photo_path;
        $disk = Storage::disk(JournalTemplate::DISK);

        abort_unless($path && $disk->exists($path), 404);

        $response = $disk->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
        $response->setEtag(md5($path));
        $response->isNotModified($request);

        return $response;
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
