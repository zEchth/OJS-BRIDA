<x-layouts.auth title="Buat Akun">
    <x-auth-card title="Buat Akun" subtitle="Daftar untuk mengirim naskah atau menjadi reviewer di OJS BRIDA.">
        <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
            @csrf

            <x-input name="name" label="Nama Lengkap" required autofocus autocomplete="name" />
            <x-input name="email" type="email" label="Email Address" required autocomplete="email" />
            <x-input name="affiliation" label="Afiliasi / Instansi" hint="Boleh dikosongkan, bisa diisi nanti di Pengaturan." autocomplete="organization" />
            <x-input name="password" type="password" label="Password" hint="Minimal 8 karakter." required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" label="Konfirmasi Password" required autocomplete="new-password" />

            <x-button type="submit" class="w-full">Buat Akun</x-button>
        </form>

        <p class="mt-6 text-center text-sm text-ink/80">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-gold hover:text-gold-dark">Masuk</a>
        </p>
    </x-auth-card>
</x-layouts.auth>