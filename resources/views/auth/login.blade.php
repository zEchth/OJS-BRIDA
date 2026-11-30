<x-layouts.auth title="Masuk">
    <x-auth-card title="Masuk ke OJS BRIDA">
        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            @if (session('status'))
                <x-alert type="success">{{ session('status') }}</x-alert>
            @endif

            <x-input name="email" type="email" label="Email Address" placeholder="editor@academicinstitute.org" required autofocus autocomplete="email" />
            <x-input name="password" type="password" label="Password" placeholder="••••••••••••" required autocomplete="current-password" />

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-ink-soft">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-control accent-maroon">
                    Remember me
                </label>
                <a href="{{ Route::has('password.request') ? route('password.request') : '#' }}" class="font-semibold text-maroon hover:underline">
                    Lupa Password?
                </a>
            </div>

            <x-button type="submit" variant="maroon" size="lg" class="w-full">Masuk</x-button>
        </form>

        <p class="mt-6 text-center text-sm text-ink-soft">
            Belum Mempunyai Akun?
            <a href="{{ route('register') }}" class="font-bold text-maroon hover:underline">Buat akun</a>
        </p>
    </x-auth-card>
</x-layouts.auth>