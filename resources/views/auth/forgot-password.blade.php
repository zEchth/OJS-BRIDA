<x-layouts.auth title="Lupa Password">
    <x-auth-card title="Lupa password?" subtitle="Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            @if (session('status'))
                <x-alert type="success">{{ session('status') }}</x-alert>
            @endif

            <x-input name="email" type="email" label="Email Address" placeholder="nama@instansi.go.id" required autofocus autocomplete="email" />

            <x-button type="submit" variant="maroon" size="lg" class="w-full">Kirim tautan</x-button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="{{ route('login') }}" class="font-bold text-maroon hover:underline">&larr; Kembali ke halaman masuk</a>
        </p>
    </x-auth-card>
</x-layouts.auth>