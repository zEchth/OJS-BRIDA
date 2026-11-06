<x-layouts.app title="Pengaturan" heading="Pengaturan">
    <x-settings-tabs active="password" />

    <form method="POST" action="{{ route('settings.password.update') }}" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-panel title="Ubah password" subtitle="Gunakan password yang panjang dan tidak dipakai di layanan lain.">
            <div class="space-y-5 p-5">
                <x-input name="current_password" type="password" label="Password saat ini" required autocomplete="current-password" />
                <x-input name="password" type="password" label="Password baru" hint="Minimal 8 karakter dan berbeda dari password saat ini." required autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" label="Konfirmasi password baru" required autocomplete="new-password" />
            </div>

            <div class="flex justify-end border-t border-line px-5 py-4">
                <x-button type="submit" variant="gold">Simpan password</x-button>
            </div>
        </x-panel>
    </form>
</x-layouts.app>