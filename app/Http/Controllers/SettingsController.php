<?php

namespace App\Http\Controllers;

use App\Mail\EmailChangeConfirmationMail;
use App\Models\JournalTemplate;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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
        $user         = $request->user();
        $emailChanged = strcasecmp((string) $request->input('email'), $user->email) !== 0;

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'email'          => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'email_password' => $emailChanged ? ['required', 'current_password'] : ['nullable'],
            'affiliation'    => ['nullable', 'string', 'max:255'],
            'country'        => ['nullable', Rule::in(array_keys(Countries::all()))],
            'orcid'          => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'interests'      => ['nullable', 'string', 'max:1000'],
            'bio'            => ['nullable', 'string', 'max:2000'],
            'photo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'email_password.required'         => 'Masukkan password Anda untuk mengganti email.',
            'email_password.current_password' => 'Password yang Anda masukkan salah.',
            'email.unique'                    => 'Email ini sudah dipakai akun lain.',
            'photo.image'                     => 'Berkas harus berupa gambar.',
            'photo.mimes'                     => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max'                       => 'Ukuran foto maksimal 5 MB.',
        ], ['photo' => 'foto']);

        unset($data['photo'], $data['email_password']);

        if ($emailChanged) {
            $data['pending_email'] = $data['email'];
            unset($data['email']);
        }

        $oldPhoto = $user->photo_path;
        $file     = $request->file('photo');

        $storedPhoto = $file ? $file->storeAs(
            "users/{$user->id}",
            str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()),
            ['disk' => JournalTemplate::DISK],
        ) : false;

        if ($storedPhoto) {
            $data['photo_path'] = $storedPhoto;
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }

        $user->update($data);

        if ($oldPhoto && $oldPhoto !== $user->photo_path) {
            Storage::disk(JournalTemplate::DISK)->delete($oldPhoto);
        }

        if ($emailChanged) {
            Mail::to($user->pending_email)->queue(EmailChangeConfirmationMail::for($user));

            return redirect()->route('settings.profile')->with('status', "Profil disimpan. Buka link yang kami kirim ke {$user->pending_email} untuk mengganti email.");
        }

        return redirect()->route('settings.profile')->with('status', 'Profil berhasil diperbarui.');
    }

    /** Foto profil hanya dapat dibuka pemiliknya (cache privat). */
    public function photo(Request $request): Response
    {
        $path = $request->user()->photo_path;
        $disk = Storage::disk(JournalTemplate::DISK);

        $headers = ['Cache-Control' => 'private, max-age=86400'];

        abort_unless($path, 404);

        $notModified = response('', 200, $headers)->setEtag(md5($path));

        if ($notModified->isNotModified($request)) {
            return $notModified;
        }

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, $headers)->setEtag(md5($path));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ]);

        // Cast "hashed" pada model User meng-hash password otomatis
        $request->user()->update(['password' => $request->input('password')]);

        // Sesi ini tetap masuk dengan ID baru; sesi di perangkat lain dikeluarkan oleh middleware auth.session
        $request->session()->regenerate();

        return redirect()->route('settings.profile')->with('status', 'Password berhasil diperbarui.');
    }
}
