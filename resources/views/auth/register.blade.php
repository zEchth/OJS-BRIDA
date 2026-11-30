<x-layouts.auth title="Buat Akun">
    {{-- Kartu lebar dengan dua kolom di layar sm ke atas supaya formulir muat tanpa digulir; satu kolom di ponsel --}}
    <x-auth-card wide title="Buat Akun" subtitle="Daftar untuk mengirim naskah atau menjadi reviewer di OJS BRIDA.">
        <form method="POST" action="{{ route('register.store') }}" class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
            @csrf

            <x-input name="name" label="Nama Lengkap" required autofocus autocomplete="name" />
            <x-input name="email" type="email" label="Email Address" required autocomplete="email" />
            <div class="sm:col-span-2">
                <x-input name="affiliation" label="Afiliasi / Instansi" hint="Boleh dikosongkan, bisa diisi nanti di Pengaturan." autocomplete="organization" />
            </div>
            <x-input name="password" type="password" label="Password" hint="Minimal 8 karakter." required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" label="Konfirmasi Password" required autocomplete="new-password" />

            @if ($privacyPolicy)
                <div class="sm:col-span-2">
                    <x-checkbox name="privacy" value="1" :checked="(bool) old('privacy')" required>
                        Saya telah membaca dan menyetujui
                        <a href="{{ route('site.privacy') }}" target="_blank" rel="noopener" class="font-semibold text-maroon underline decoration-maroon/40 underline-offset-2 hover:decoration-maroon">Kebijakan Privasi</a>.
                    </x-checkbox>
                    @error('privacy')
                        <p class="mt-1.5 text-xs font-medium text-bad">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <x-button type="submit" variant="maroon" size="lg" class="w-full sm:col-span-2">Buat Akun</x-button>
        </form>

        <p class="mt-6 text-center text-sm text-ink-soft">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-maroon hover:underline">Masuk</a>
        </p>
    </x-auth-card>
</x-layouts.auth>