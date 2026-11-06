{{-- app.blade.php --}}

@props(['title' => null, 'heading' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
    @php
        $user = auth()->user();
        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    @endphp

    {{-- Latar gelap saat sidebar terbuka di layar kecil --}}
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-40 bg-ink/50 lg:hidden" @click="sidebar = false"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-navy text-white transition-transform lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <div class="px-6 pb-4 pt-6">
            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda">
                <x-logo tone="light" />
            </a>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-4" aria-label="Menu utama">
            @foreach ($navItems as $item)
                @if ($item['href'])
                    <a href="{{ $item['href'] }}"
                       class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-white text-navy' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <x-icon :name="$item['icon']" class="h-[18px] w-[18px]" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if ($item['badge'])
                            <span class="rounded-full bg-gold px-2 py-0.5 text-[11px] font-bold text-white">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @else
                    <span class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-white/40" title="Segera tersedia">
                        <x-icon :name="$item['icon']" class="h-[18px] w-[18px]" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                        <span class="text-[10px] font-semibold uppercase tracking-wide">segera</span>
                    </span>
                @endif
            @endforeach
        </nav>

        {{-- Kartu pengguna + pemilih peran + tombol keluar --}}
        <div class="relative border-t border-white/10 p-4" x-data="{ open: false }">
            <div x-show="open" x-cloak @click.outside="open = false"
                 class="absolute bottom-full left-4 right-4 mb-2 max-h-80 overflow-y-auto rounded-lg border border-line bg-white p-2 text-ink shadow-lg">

                @if ($myAssignments->count() > 1)
                    <p class="px-3 pb-1 pt-2 text-[11px] font-bold uppercase tracking-wide text-muted">Ganti peran</p>

                    @foreach ($myAssignments as $a)
                        <form method="POST" action="{{ route('context.update') }}">
                            @csrf
                            <input type="hidden" name="assignment_id" value="{{ $a->id }}">
                            <button type="submit"
                                    class="flex w-full items-start gap-2 rounded-md px-3 py-2 text-left text-sm transition hover:bg-sand {{ $a->id === $activeAssignment?->id ? 'bg-sand' : '' }}">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold">{{ $a->role->name }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $a->journal?->name ?? 'Seluruh sistem' }}</span>
                                </span>
                                @if ($a->id === $activeAssignment?->id)
                                    <x-icon name="check-circle" class="mt-0.5 h-4 w-4 text-ok" />
                                @endif
                            </button>
                        </form>
                    @endforeach

                    <div class="my-2 border-t border-line"></div>
                @endif

                <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm transition hover:bg-sand">
                    <x-icon name="home" class="h-4 w-4" /> Ke beranda publik
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm text-bad transition hover:bg-bad-soft">
                        <x-icon name="log-out" class="h-4 w-4" /> Keluar
                    </button>
                </form>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" @click="open = !open"
                        class="flex min-w-0 flex-1 items-center gap-3 rounded-md p-1 text-left transition hover:bg-white/10"
                        aria-haspopup="true" :aria-expanded="open">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold text-sm font-bold text-white">{{ $initial }}</span>
                    <span class="min-w-0 flex-1 leading-tight">
                        <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-gold-soft/90">{{ $activeAssignment?->role->name ?? 'Belum ada peran' }}</span>
                    </span>
                    <x-icon name="chevrons-up-down" class="h-4 w-4 shrink-0 text-white/60" />
                </button>
            </div>
        </div>
    </aside>

    {{-- Area konten --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex items-center gap-4 border-b border-line bg-cream/95 px-6 py-4 backdrop-blur">
            <button type="button" class="rounded-md p-2 text-ink hover:bg-sand lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>

            <div class="min-w-0 flex-1">
                <h1 class="truncate text-2xl font-bold tracking-tight">{{ $heading ?? $title }}</h1>
                @if ($activeAssignment?->journal)
                    <p class="truncate text-xs text-muted">{{ $activeAssignment->journal->name }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="shrink-0">{{ $actions }}</div>
            @endisset
        </header>

        <main class="px-6 py-8">
            @if (session('status'))
                <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
            @endif

            @if ($errors->has('general'))
                <x-alert type="error" class="mb-6">{{ $errors->first('general') }}</x-alert>
            @endif

            {{ $slot }}
        </main>
    </div>
</body>
</html>