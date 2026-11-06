@props(['title' => null, 'showSubmit' => true])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream font-sans text-ink">
    @php
        // Halaman statis (Tentang, Legalitas, Akreditasi) dibuat di fase berikutnya
        $nav = [
            ['label' => 'Beranda',    'href' => route('home'), 'active' => request()->routeIs('home')],
            ['label' => 'Tentang',    'href' => '#',           'active' => false],
            ['label' => 'Legalitas',  'href' => '#',           'active' => false],
            ['label' => 'Akreditasi', 'href' => '#',           'active' => false],
            ['label' => 'Kontak',     'href' => '#footer-kontak', 'active' => false],
        ];
    @endphp

    <header class="sticky top-0 z-50 border-b border-line bg-cream/95 backdrop-blur" x-data="{ open: false }">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-3">
            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda">
                <x-logo />
            </a>

            <nav class="hidden items-center gap-8 lg:flex">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}"
                       class="text-[13px] font-medium uppercase tracking-wide transition {{ $item['active'] ? 'text-ink underline decoration-2 underline-offset-8' : 'text-ink/70 hover:text-ink' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <x-button variant="outline" size="sm" :href="route('dashboard')">Dasbor</x-button>
                @endauth

                @if ($showSubmit)
                    <x-button variant="gold" size="sm" :href="auth()->check() ? route('dashboard') : route('login')">
                        Kirim Naskah
                    </x-button>
                @endif

                <button type="button" class="rounded-md p-2 text-ink hover:bg-sand lg:hidden" @click="open = !open" aria-label="Menu">
                    <x-icon name="menu" />
                </button>
            </div>
        </div>

        <nav x-show="open" x-cloak class="border-t border-line px-6 py-3 lg:hidden">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" class="block py-2 text-[13px] font-medium uppercase tracking-wide text-ink/80">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer id="footer-kontak" class="bg-navy text-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:grid-cols-2">
            <div>
                <x-logo tone="light" />
                <p class="mt-6 text-sm font-medium">BRIDA KOTA MAKASSAR</p>
                <p class="text-sm text-white/80">© {{ now()->year }}. Seluruh hak cipta dilindungi.</p>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wide">Kontak</h4>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-white/80">
                    Jl. Ahmad Yani No 2 Kecamatan Ujung Pandang, Kota Makassar, Sulawesi Selatan.<br>
                    balitbangdamks@gmail.com
                </p>
            </div>
        </div>
    </footer>
</body>
</html>