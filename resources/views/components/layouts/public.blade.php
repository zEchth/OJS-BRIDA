{{-- components/layouts/public.blade.php (publik: header sticky + footer navy) --}}
@props(['title' => null, 'journal' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-cream font-sans text-ink">
    @php
        $nav = [
            ['label' => 'Beranda',    'href' => route('home'), 'active' => request()->routeIs('home')],
            ['label' => 'Tentang',    'href' => route('site.tentang'),   'active' => request()->routeIs('site.tentang')],
            ['label' => 'Legalitas',  'href' => route('site.legalitas'), 'active' => request()->routeIs('site.legalitas')],
            ['label' => 'Akreditasi', 'href' => route('site.akreditasi'), 'active' => request()->routeIs('site.akreditasi')],
            ['label' => 'Kontak',     'href' => '#footer-kontak', 'active' => false],
        ];

        // Halaman publik jurnal memakai menu khusus jurnal; tujuan selain Home dan Issue belum dibuat
        if ($journal) {
            $nav = [
                ['label' => 'Home',            'href' => route('journal.home', $journal),    'active' => request()->routeIs('journal.home')],
                ['label' => 'Editorial Team',  'href' => route('journal.team', $journal),    'active' => request()->routeIs('journal.team')],
                ['label' => 'Issue',           'href' => route('journal.archive', $journal), 'active' => request()->routeIs('journal.archive', 'journal.issue')],
                ['label' => 'Announcements',   'href' => route('journal.announcements.index', $journal), 'active' => request()->routeIs('journal.announcements.*')],
                ['label' => 'About',           'href' => route('journal.page', [$journal, 'about']), 'active' => request()->routeIs('journal.page') && request()->route('slug') === 'about'],
            ];
        }
    @endphp

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-md focus:bg-navy focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten
    </a>

    <header class="sticky top-0 z-50 border-b border-line bg-cream/90 backdrop-blur-md transition-shadow duration-300"
            x-data="{ open: false, scrolled: false }"
            @scroll.window.passive="scrolled = window.scrollY > 4"
            @keydown.escape.window="open = false"
            :class="scrolled && 'shadow-header'">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-3">
            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda" class="rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 focus-visible:ring-offset-2">
                <x-logo />
            </a>

            <nav class="hidden items-center gap-8 lg:flex" aria-label="Menu utama">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="relative py-1 text-compact font-medium uppercase tracking-wide transition-colors duration-200 after:absolute after:inset-x-0 after:-bottom-1 after:h-0.5 after:origin-left after:rounded-full after:bg-gold after:transition-transform after:duration-300 hover:text-ink hover:after:scale-x-100 focus:outline-none focus-visible:text-ink focus-visible:after:scale-x-100 {{ $item['active'] ? 'text-ink after:scale-x-100' : 'text-ink-soft after:scale-x-0' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                @guest
                    <x-button variant="ghost" size="sm" :href="route('register')">Daftar</x-button>
                    <x-button variant="gold" size="sm" :href="route('login')">Masuk</x-button>
                @else
                    <div class="relative" x-data="{ profileOpen: false }" @keydown.escape.window="profileOpen = false" @click.outside="profileOpen = false">
                        <button type="button" @click="profileOpen = !profileOpen" aria-haspopup="true" :aria-expanded="profileOpen" aria-label="Menu profil {{ auth()->user()->name }}"
                                class="inline-flex max-w-48 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm font-semibold text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                            @if (auth()->user()->photoUrl())
                                <img src="{{ auth()->user()->photoUrl() }}" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover">
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gold text-xs font-bold text-ink">{{ auth()->user()->initial() }}</span>
                            @endif
                            <span class="truncate">{{ auth()->user()->name }}</span>
                            <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted transition-transform" x-bind:class="profileOpen && 'rotate-180'" />
                        </button>

                        <div x-show="profileOpen" x-cloak
                             x-transition:enter="transition duration-150 ease-out"
                             x-transition:enter-start="-translate-y-1 scale-95 opacity-0"
                             x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                             x-transition:leave="transition duration-100 ease-in"
                             x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                             x-transition:leave-end="-translate-y-1 scale-95 opacity-0"
                             class="absolute right-0 top-full z-50 mt-2 w-56 origin-top-right rounded-xl border border-line-strong bg-white p-2 shadow-pop">
                            <p class="truncate px-3 pb-2 pt-1 text-xs text-muted">Masuk sebagai <span class="font-semibold text-ink">{{ auth()->user()->name }}</span></p>
                            <div class="mb-1 border-t border-line"></div>

                            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                                <x-icon name="home" class="h-4 w-4" /> Dashboard
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm text-bad transition hover:bg-bad-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-bad/40">
                                    <x-icon name="log-out" class="h-4 w-4" /> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @endguest

                <button type="button" class="rounded-md p-2 text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 lg:hidden"
                        @click="open = !open" :aria-expanded="open" aria-controls="menu-seluler" aria-label="Menu">
                    <span x-show="! open"><x-icon name="menu" /></span>
                    <span x-show="open" x-cloak>
                        <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </span>
                </button>
            </div>
        </div>

        <nav id="menu-seluler" x-show="open" x-cloak
             x-transition:enter="transition duration-200 ease-out"
             x-transition:enter-start="-translate-y-1 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition duration-150 ease-in"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="-translate-y-1 opacity-0"
             class="border-t border-line px-4 py-3 lg:hidden" aria-label="Menu seluler">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" @click="open = false"
                   @if ($item['active']) aria-current="page" @endif
                   class="block rounded-md px-3 py-2.5 text-compact font-medium uppercase tracking-wide transition {{ $item['active'] ? 'bg-gold-soft text-ink' : 'text-ink-soft hover:bg-sand hover:text-ink' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </header>

    <main id="konten" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

    <footer id="footer-kontak" class="bg-navy text-white">
        <div class="h-px bg-linear-to-r from-transparent via-gold/60 to-transparent" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:grid-cols-2">
            <div>
                <x-logo tone="light" />
                <p class="mt-6 text-sm font-medium">BRIDA KOTA MAKASSAR</p>
            </div>
            <div>
                @php
                    $contact   = \App\Models\SiteContact::current();
                    $linkClass = 'underline-offset-4 transition hover:text-white hover:underline focus:outline-none focus-visible:text-white focus-visible:underline';
                @endphp
                <h4 class="text-xs font-bold uppercase tracking-wide">Kontak</h4>
                <address class="mt-4 max-w-md space-y-2 text-sm not-italic leading-relaxed text-white/80">
                    @if (filled($contact->address))
                        <p class="whitespace-pre-line">{{ $contact->address }}</p>
                    @endif
                    @if (filled($contact->email))
                        <p><a href="mailto:{{ $contact->email }}" class="{{ $linkClass }}">{{ $contact->email }}</a></p>
                    @endif
                    @if ($contact->phoneHref())
                        <p><a href="tel:{{ $contact->phoneHref() }}" class="{{ $linkClass }}">{{ $contact->phone }}</a></p>
                    @endif
                    @if (filled($contact->service_hours))
                        <p>{{ $contact->service_hours }}</p>
                    @endif
                </address>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-4">
                <p class="text-sm text-white/80">© {{ now()->year }}. Seluruh hak cipta dilindungi.@if (\App\Models\SitePage::activePrivacyPolicy()) · <a href="{{ route('site.privacy') }}" class="underline-offset-4 transition hover:text-white hover:underline focus:outline-none focus-visible:text-white focus-visible:underline">Kebijakan Privasi</a>@endif</p>
                <button type="button"
                        x-data
                        @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                        class="group inline-flex items-center gap-2 rounded-md px-2 py-1 text-sm text-white/80 transition hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                    Kembali ke atas
                    <svg class="h-4 w-4 transition-transform duration-200 group-hover:-translate-y-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></svg>
                </button>
            </div>
        </div>
    </footer>
</body>
</html>
