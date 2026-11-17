{{-- components/layouts/app.blade.php (dasbor: sidebar navy + header sticky) --}}

@props(['title' => null, 'heading' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="ui-compact">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink"
      x-data="{ sidebar: false, scrolled: false, navigating: false, navTimer: null }"
      x-bind:class="sidebar && 'overflow-hidden lg:overflow-auto'"
      @keydown.escape.window="sidebar = false"
      @scroll.window.passive="scrolled = window.scrollY > 4"
      @beforeunload.window="navigating = true; clearTimeout(navTimer); navTimer = setTimeout(() => navigating = false, 8000)"
      @pageshow.window="navigating = false">
    @php
        $user = auth()->user();
        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    @endphp

    {{-- Lompat ke konten (pembaca layar & keyboard) --}}
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-md focus:bg-navy focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten
    </a>

    {{-- Garis kemajuan tipis saat berpindah halaman atau mengirim form --}}
    <div class="pointer-events-none fixed inset-x-0 top-0 z-[60] h-0.5" aria-hidden="true">
        <div class="h-full bg-gold shadow-[0_0_8px_rgb(199_129_26/0.7)] transition-[width,opacity] ease-out"
             :class="navigating ? 'w-[85%] opacity-100 duration-[8000ms]' : 'w-0 opacity-0 duration-200'"></div>
    </div>

    {{-- Latar gelap saat sidebar terbuka di layar kecil --}}
    <div x-show="sidebar" x-cloak
         x-transition:enter="transition-opacity duration-300 ease-out"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-200 ease-in"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-40 bg-ink/50 backdrop-blur-sm lg:hidden" @click="sidebar = false" aria-hidden="true"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-linear-to-b from-navy to-[#0b1730] text-white transition-transform duration-300 ease-out lg:translate-x-0"
           :class="sidebar ? 'translate-x-0 shadow-pop' : '-translate-x-full'">
        <div class="border-b border-white/10 px-6 pb-5 pt-6">
            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda" class="inline-block rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 focus-visible:ring-offset-2 focus-visible:ring-offset-navy">
                <x-logo tone="light" />
            </a>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 [scrollbar-color:rgb(255_255_255/0.2)_transparent] [scrollbar-width:thin]" aria-label="Menu utama">
            @foreach ($navItems as $item)
                @if ($item['href'])
                    <a href="{{ $item['href'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="group relative flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 {{ $item['active'] ? 'bg-white text-navy shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        @if ($item['active'])
                            <span class="absolute -left-3 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-gold" aria-hidden="true"></span>
                        @endif
                        <x-icon :name="$item['icon']" class="h-[1.125rem] w-[1.125rem] shrink-0 transition duration-200 {{ $item['active'] ? 'text-gold' : 'text-white/60 group-hover:text-white' }}" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if ($item['badge'])
                            <span class="rounded-full bg-gold px-2 py-0.5 text-[0.6875rem] font-bold tabular-nums text-ink">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @else
                    <span class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-white/40" title="Segera tersedia" aria-disabled="true">
                        <x-icon :name="$item['icon']" class="h-[1.125rem] w-[1.125rem] shrink-0" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                        <span class="rounded-full border border-white/15 px-2 py-0.5 text-[0.6875rem] font-semibold">Segera</span>
                    </span>
                @endif
            @endforeach
        </nav>

        {{-- Kartu pengguna + pemilih peran + tombol keluar --}}
        <div class="relative border-t border-white/10 p-3" x-data="{ open: false }" @keydown.escape.window="open = false">
            <div x-show="open" x-cloak @click.outside="open = false"
                 x-transition:enter="transition duration-150 ease-out"
                 x-transition:enter-start="translate-y-1 scale-95 opacity-0"
                 x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                 x-transition:leave="transition duration-100 ease-in"
                 x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                 x-transition:leave-end="translate-y-1 scale-95 opacity-0"
                 class="absolute bottom-full left-3 right-3 mb-2 max-h-80 origin-bottom overflow-y-auto rounded-xl border border-line-strong bg-white p-2 text-ink shadow-pop">

                @if ($myAssignments->count() > 1)
                    <p class="px-3 pb-1 pt-2 text-[0.6875rem] font-bold uppercase tracking-wide text-muted">Ganti peran</p>

                    @foreach ($myAssignments as $a)
                        @php
                            $isAuthorRole = $a->role->slug === 'author';
                            $isCurrent    = $a->id === $activeAssignment?->id || ($isAuthorRole && $activeAssignment?->role->slug === 'author');
                        @endphp
                        <form method="POST" action="{{ route('context.update') }}">
                            @csrf
                            <input type="hidden" name="assignment_id" value="{{ $a->id }}">
                            <button type="submit"
                                    class="flex w-full items-start gap-2 rounded-md px-3 py-2 text-left text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 {{ $isCurrent ? 'bg-gold-soft' : 'hover:bg-sand' }}">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold">{{ $a->role->name }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $isAuthorRole ? 'Semua jurnal' : ($a->journal?->name ?? 'Seluruh sistem') }}</span>
                                </span>
                                @if ($isCurrent)
                                    <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-ok" />
                                @endif
                            </button>
                        </form>
                    @endforeach

                    <div class="my-2 border-t border-line"></div>
                @endif

                <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                    <x-icon name="home" class="h-4 w-4" /> Ke beranda publik
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm text-bad transition hover:bg-bad-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-bad/40">
                        <x-icon name="log-out" class="h-4 w-4" /> Keluar
                    </button>
                </form>
            </div>

            <button type="button" @click="open = !open"
                    class="flex w-full min-w-0 items-center gap-3 rounded-lg p-2 text-left transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60"
                    :class="open && 'bg-white/10'"
                    aria-haspopup="true" :aria-expanded="open">
                @if ($user->photoUrl())
                    <img src="{{ $user->photoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover ring-2 ring-gold/40 ring-offset-2 ring-offset-navy">
                @else
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold text-sm font-bold text-ink ring-2 ring-gold/40 ring-offset-2 ring-offset-navy">{{ $initial }}</span>
                @endif
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-gold-soft/90">{{ $activeAssignment?->role->name ?? 'Belum ada peran' }}</span>
                </span>
                <x-icon name="chevrons-up-down" class="h-4 w-4 shrink-0 text-white/60" />
            </button>
        </div>
    </aside>

    {{-- Area konten --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-line bg-cream/85 px-4 py-3.5 backdrop-blur-md transition-shadow duration-300 sm:gap-4 sm:px-6 sm:py-4"
                :class="scrolled && 'shadow-[0_6px_16px_-12px_rgb(15_27_51/0.35)]'">
            <button type="button" class="rounded-md p-2 text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>

            <div class="min-w-0 flex-1">
                <h1 class="truncate text-xl font-bold tracking-tight sm:text-2xl">{{ $heading ?? $title }}</h1>
                @if ($activeAssignment?->journal && $activeAssignment->role->slug !== 'author')
                    <p class="mt-0.5 flex items-center gap-1.5 text-xs text-muted">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                        <span class="truncate">{{ $activeAssignment->journal->name }}</span>
                    </p>
                @endif
            </div>

            @isset($actions)
                <div class="shrink-0">{{ $actions }}</div>
            @endisset
        </header>

        <main id="konten" tabindex="-1" class="mx-auto w-full max-w-7xl px-4 py-6 focus:outline-none sm:px-6 sm:py-8">
            @if (session('status'))
                <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
            @endif

            @if (session('warning'))
                <x-alert type="warning" class="mb-6">{{ session('warning') }}</x-alert>
            @endif

            @if ($errors->has('general'))
                <x-alert type="error" class="mb-6">{{ $errors->first('general') }}</x-alert>
            @endif

            {{ $slot }}
        </main>
    </div>

    <x-confirm-dialog />
</body>
</html>
