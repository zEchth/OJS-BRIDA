<x-layouts.auth title="Atur Ulang Password">
    <x-auth-card title="Atur ulang password" subtitle="Buat password baru untuk akun Anda.">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-input name="email" type="email" label="Email Address" :value="$email" required autocomplete="email" />
            <x-input name="password" type="password" label="Password baru" hint="Minimal 8 karakter." required autofocus autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" label="Konfirmasi password baru" required autocomplete="new-password" />

            <x-button type="submit" variant="maroon" size="lg" class="w-full">Simpan password baru</x-button>
        </form>
    </x-auth-card>
</x-layouts.auth>