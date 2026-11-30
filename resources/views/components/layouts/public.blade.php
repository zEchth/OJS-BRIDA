{{-- components/layouts/public.blade.php (publik: header sticky + footer maroon gelap, senada SIGAP BRIDA) --}}
@props(['title' => null, 'journal' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="site-public flex min-h-screen flex-col bg-cream font-sans text-ink"
      x-data="{ menu: false }"
      x-bind:class="menu && 'overflow-hidden lg:overflow-auto'"
      @keydown.escape.window="menu = false">
    @php
        $nav = [
            ['label' => 'Beranda',    'icon' => 'home',         'href' => route('home'), 'active' => request()->routeIs('home')],
            ['label' => 'Tentang',    'icon' => 'info',         'href' => route('site.tentang'),   'active' => request()->routeIs('site.tentang')],
            ['label' => 'Legalitas',  'icon' => 'scale',        'href' => route('site.legalitas'), 'active' => request()->routeIs('site.legalitas')],
            ['label' => 'Akreditasi', 'icon' => 'check-circle', 'href' => route('site.akreditasi'), 'active' => request()->routeIs('site.akreditasi')],
            ['label' => 'Kontak',     'icon' => 'mail',         'href' => '#footer-kontak', 'active' => false],
        ];

        // Halaman publik jurnal memakai menu khusus jurnal; tujuan selain Home dan Issue belum dibuat
        if ($journal) {
            $nav = [
                ['label' => 'Home',            'icon' => 'home',      'href' => route('journal.home', $journal),    'active' => request()->routeIs('journal.home')],
                ['label' => 'Editorial Team',  'icon' => 'users',     'href' => route('journal.team', $journal),    'active' => request()->routeIs('journal.team')],
                ['label' => 'Issue',           'icon' => 'book-open', 'href' => route('journal.archive', $journal), 'active' => request()->routeIs('journal.archive', 'journal.issue')],
                ['label' => 'Announcements',   'icon' => 'bell',      'href' => route('journal.announcements.index', $journal), 'active' => request()->routeIs('journal.announcements.*')],
                ['label' => 'About',           'icon' => 'info',      'href' => route('journal.page', [$journal, 'about']), 'active' => request()->routeIs('journal.page') && request()->route('slug') === 'about'],
            ];
        }
    @endphp

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-md focus:bg-maroon focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten
    </a>

    <header class="sticky top-0 z-40 border-b border-line bg-cream/90 backdrop-blur-md transition-shadow duration-300"
            x-data="{ scrolled: false }"
            @scroll.window.passive="scrolled = window.scrollY > 4"
            :class="scrolled && 'shadow-header'">
        <div class="mx-auto flex max-w-page items-center gap-3 px-4 py-3 sm:gap-6 sm:px-6">
            <button type="button" class="-ml-1 rounded-md p-2 text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 lg:hidden"
                    @click="menu = true" :aria-expanded="menu" aria-controls="menu-seluler" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>

            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda" class="min-w-0 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 focus-visible:ring-offset-2">
                <x-logo />
            </a>

            <nav class="hidden flex-1 items-center justify-center gap-8 lg:flex" aria-label="Menu utama">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="relative py-1 text-compact font-medium uppercase tracking-wide transition-colors duration-200 after:absolute after:inset-x-0 after:-bottom-1 after:h-0.5 after:origin-left after:rounded-full after:bg-maroon after:transition-transform after:duration-300 hover:text-maroon hover:after:scale-x-100 focus:outline-none focus-visible:text-maroon focus-visible:after:scale-x-100 {{ $item['active'] ? 'text-maroon after:scale-x-100' : 'text-ink-soft after:scale-x-0' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="ml-auto flex shrink-0 items-center gap-3">
                @guest
                    <span class="hidden sm:contents"><x-button variant="ghost" size="sm" :href="route('register')">Daftar</x-button></span>
                    <x-button variant="maroon-outline" size="sm" :href="route('login')">Masuk</x-button>
                @else
                    <div class="relative" x-data="{ profileOpen: false }" @keydown.escape.window="profileOpen = false" @click.outside="profileOpen = false">
                        <button type="button" @click="profileOpen = !profileOpen" aria-haspopup="true" :aria-expanded="profileOpen" aria-label="Menu profil {{ auth()->user()->name }}"
                                class="inline-flex max-w-48 items-center gap-2 rounded-md p-1 text-sm font-semibold text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 sm:px-2.5 sm:py-1.5">
                            @if (auth()->user()->photoUrl())
                                <img src="{{ auth()->user()->photoUrl() }}" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover">
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gold text-xs font-bold text-ink">{{ auth()->user()->initial() }}</span>
                            @endif
                            <span class="hidden truncate sm:inline">{{ auth()->user()->name }}</span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 shrink-0 text-muted transition-transform sm:block" x-bind:class="profileOpen && 'rotate-180'" />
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
            </div>
        </div>
    </header>

    {{-- Menu seluler: laci maroon dari kiri (bentuknya sama dengan sidebar dashboard). Diletakkan di luar header karena
         backdrop-blur header menjadi acuan posisi elemen fixed di dalamnya. --}}
    <div x-show="menu" x-cloak
         x-transition:enter="transition-opacity duration-300 ease-out"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-200 ease-in"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 bg-ink/50 backdrop-blur-sm lg:hidden" @click="menu = false" aria-hidden="true"></div>

    <aside id="menu-seluler" x-cloak
           class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-linear-to-b from-maroon to-maroon-deep text-white transition-transform duration-300 ease-out lg:hidden"
           :class="menu ? 'translate-x-0 shadow-pop' : '-translate-x-full'"
           x-bind:inert="! menu" inert>
        <div class="flex items-center justify-between gap-3 border-b border-white/10 py-5 pl-6 pr-3">
            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda" class="min-w-0 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 focus-visible:ring-offset-2 focus-visible:ring-offset-maroon">
                <x-logo tone="light" />
            </a>
            <button type="button" class="shrink-0 rounded-md p-2 text-white/75 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60"
                    @click="menu = false" aria-label="Tutup menu">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 [scrollbar-color:rgb(255_255_255/0.2)_transparent] [scrollbar-width:thin]" aria-label="Menu seluler">
            @if ($journal)
                <p class="truncate px-3 pb-2 eyebrow font-bold text-white/70">{{ $journal->name }}</p>
            @endif
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" @click="menu = false"
                   @if ($item['active']) aria-current="page" @endif
                   class="group relative flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 {{ $item['active'] ? 'bg-white text-maroon shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    @if ($item['active'])
                        <span class="absolute -left-3 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-white" aria-hidden="true"></span>
                    @endif
                    <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0 transition duration-200 {{ $item['active'] ? 'text-maroon' : 'text-white/60 group-hover:text-white' }}" />
                    <span class="flex-1">{{ $item['label'] }}</span>
                </a>
            @endforeach
            @if ($journal)
                <div class="mx-3 my-3 border-t border-white/10"></div>
                <a href="{{ route('home') }}" class="group flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-white/75 transition duration-200 hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                    <x-icon name="arrow-left" class="h-4.5 w-4.5 shrink-0 text-white/60 group-hover:text-white" />
                    <span class="flex-1">Ke beranda portal</span>
                </a>
            @endif
        </nav>

        <div class="border-t border-white/10 p-3">
            @guest
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('register') }}" class="flex items-center justify-center rounded-md border border-white/25 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">Daftar</a>
                    <x-button variant="light" :href="route('login')" class="w-full justify-center">Masuk</x-button>
                </div>
            @else
                <div class="flex min-w-0 items-center gap-3 p-2">
                    @if (auth()->user()->photoUrl())
                        <img src="{{ auth()->user()->photoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover ring-2 ring-gold/40 ring-offset-2 ring-offset-maroon-deep">
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold text-sm font-bold text-ink ring-2 ring-gold/40 ring-offset-2 ring-offset-maroon-deep">{{ auth()->user()->initial() }}</span>
                    @endif
                    <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ auth()->user()->name }}</span>
                </div>
                <a href="{{ route('dashboard') }}" class="group flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                    <x-icon name="layers" class="h-4.5 w-4.5 shrink-0 text-white/60 group-hover:text-white" /> Dashboard
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-left text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60">
                        <x-icon name="log-out" class="h-4.5 w-4.5 shrink-0" /> Keluar
                    </button>
                </form>
            @endguest
        </div>
    </aside>

    <main id="konten" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

    <footer id="footer-kontak" class="bg-maroon-deep text-white">
        <div class="h-px bg-linear-to-r from-transparent via-white/30 to-transparent" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-page gap-10 px-4 py-12 sm:px-6 md:grid-cols-2">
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
            <div class="mx-auto flex max-w-page flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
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
