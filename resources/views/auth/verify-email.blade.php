{{-- auth/verify-email.blade.php
     Akun yang belum memverifikasi email hanya bisa membuka halaman ini (middleware "verified").
     Tautan verifikasi dikirim saat mendaftar dan bisa dikirim ulang dari sini. --}}
<x-layouts.auth title="Verifikasi Email">
    <x-auth-card title="Verifikasi email Anda"
                 subtitle="Kami telah mengirim tautan verifikasi ke email Anda. Klik tautan tersebut untuk mulai memakai OJS BRIDA.">
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        <p class="mt-4 text-center text-sm text-ink-soft">
            Tautan dikirim ke <span class="font-semibold text-ink">{{ $email }}</span>.
            Tidak menerima email? Periksa folder spam atau kirim ulang tautannya.
        </p>

        <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
            @csrf
            <x-button type="submit" variant="maroon" size="lg" class="w-full">Kirim ulang tautan verifikasi</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-sm font-semibold text-ink-soft hover:text-ink">Keluar</button>
        </form>
    </x-auth-card>
</x-layouts.auth>
