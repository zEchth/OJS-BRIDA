{{-- components/layouts/app.blade.php (dasbor: sidebar navy + header sticky)
     Props : title, heading (judul header), back (alamat halaman sebelumnya; bila diisi tampil tombol ikon panah di kiri judul),
             backLabel (nama halaman tujuan untuk tooltip dan pembaca layar: "Kembali ke ...")
     Slot  : default. Header hanya berisi navigasi: tombol kembali, judul, lonceng notifikasi, dan menu profil. Tombol
             tindakan halaman ditaruh di isi halaman, dekat data yang diubahnya (kepala kartu atau baris pencarian) --}}

@props(['title' => null, 'heading' => null, 'back' => null, 'backLabel' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-favicon />
    {{-- Pasang status sidebar ciut sebelum halaman digambar supaya tidak berkedip (lihat varian sidebar-collapsed di app.css) --}}
    <script>try { if (localStorage.getItem('sidebar') === 'collapsed') { document.documentElement.dataset.sidebar = 'collapsed'; } } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink"
      x-data="{
          sidebar: false, scrolled: false, navigating: false, navTimer: null,
          collapsed: document.documentElement.dataset.sidebar === 'collapsed',
          toggleCollapsed() {
              this.collapsed = ! this.collapsed;
              if (this.collapsed) { document.documentElement.dataset.sidebar = 'collapsed'; } else { delete document.documentElement.dataset.sidebar; }
              try { localStorage.setItem('sidebar', this.collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
          },
      }"
      x-bind:class="sidebar && 'overflow-hidden lg:overflow-auto'"
      @keydown.escape.window="sidebar = false"
      @scroll.window.passive="scrolled = window.scrollY > 4"
      @beforeunload.window="navigating = true; clearTimeout(navTimer); navTimer = setTimeout(() => navigating = false, 8000)"
      @pageshow.window="navigating = false">
    {{-- Lompat ke konten (pembaca layar & keyboard) --}}
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-md focus:bg-navy focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten
    </a>

    {{-- Garis kemajuan tipis saat berpindah halaman atau mengirim form --}}
    <div class="pointer-events-none fixed inset-x-0 top-0 z-[60] h-0.5" aria-hidden="true">
        <div class="h-full bg-gold shadow-glow-gold transition-[width,opacity] ease-out"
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

    {{-- Sidebar: di lg ke atas bisa diciutkan menjadi deretan ikon (w-18) lewat tombol di samping logo; label tetap ada untuk pembaca layar --}}
    <aside id="menu-samping" class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-linear-to-b from-navy to-[#0b1730] text-white transition-[translate,width] duration-300 ease-out lg:translate-x-0 lg:sidebar-collapsed:w-18"
           :class="sidebar ? 'translate-x-0 shadow-pop' : '-translate-x-full'">
        <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-5 pl-6 pr-3 pt-6 lg:sidebar-collapsed:flex-col lg:sidebar-collapsed:gap-3 lg:sidebar-collapsed:px-0 lg:sidebar-collapsed:pb-3">
            <a href="{{ route('home') }}" aria-label="OJS BRIDA, ke beranda" class="inline-block rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 focus-visible:ring-offset-2 focus-visible:ring-offset-navy">
                <span class="lg:sidebar-collapsed:hidden"><x-logo tone="light" /></span>
                <span class="hidden lg:sidebar-collapsed:block"><x-logo tone="light" :mark-only="true" /></span>
            </a>

            {{-- Ciutkan/lebarkan sidebar (lg ke atas): ikon saja, di samping logo; saat ciut turun ke bawah logo. Pilihan diingat per browser --}}
            <button type="button" x-on:click="toggleCollapsed()" aria-controls="menu-samping" x-bind:aria-expanded="(! collapsed).toString()"
                    title="Persempit menu" aria-label="Persempit menu"
                    x-bind:title="collapsed ? 'Lebarkan menu' : 'Persempit menu'" x-bind:aria-label="collapsed ? 'Lebarkan menu' : 'Persempit menu'"
                    class="hidden shrink-0 rounded-md p-2 text-white/60 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 lg:inline-flex">
                <x-icon name="panel-left-close" class="h-4.5 w-4.5 sidebar-collapsed:hidden" />
                <x-icon name="panel-left-open" class="hidden h-4.5 w-4.5 sidebar-collapsed:block" />
            </button>
        </div>

        @php
            [$pinnedItems, $mainItems] = collect($navItems)->partition('pinned');
            $navCounts = \App\Support\NavigationCounts::for(auth()->user(), $activeAssignment);
        @endphp

        <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-4 [scrollbar-color:rgb(255_255_255/0.2)_transparent] [scrollbar-width:thin]" aria-label="Menu utama">
            @foreach ($mainItems as $item)
                <x-sidebar-item :item="$item" :count="$navCounts[$item['count']] ?? 0" />
            @endforeach

            @if ($pinnedItems->isNotEmpty())
                {{-- mt-auto mendorong ke dasar sidebar; bila menu lebih tinggi dari layar, ikut bergulir di akhir --}}
                <div class="mt-auto border-t border-white/10 pt-3">
                    @foreach ($pinnedItems as $item)
                        <x-sidebar-item :item="$item" />
                    @endforeach
                </div>
            @endif
        </nav>
    </aside>

    {{-- Area konten --}}
    <div class="transition-[padding] duration-300 ease-out lg:pl-64 lg:sidebar-collapsed:pl-18">
        {{-- Tinggi tetap h-18: bilah berkas naskah menempel tepat di bawahnya (top-18). Di ponsel judul boleh dua baris
             (text-lg) dan tetap muat di tinggi itu bersama nama jurnal; mulai sm satu baris. --}}
        <header class="sticky top-0 z-30 flex items-center gap-2 border-b border-line bg-cream/85 px-4 h-18 backdrop-blur-md transition-shadow duration-300 sm:gap-4 sm:px-6"
                :class="scrolled && 'shadow-header'">
            <button type="button" class="rounded-md p-2 text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>

            @if ($back)
                <x-button variant="outline" size="icon" :href="$back" class="shrink-0" :title="'Kembali ke '.$backLabel" :aria-label="'Kembali ke '.$backLabel">
                    <x-icon name="arrow-left" class="h-4.5 w-4.5" />
                </x-button>
            @endif

            <div class="min-w-0 flex-1">
                <h1 class="font-bold tracking-tight wrap-anywhere max-sm:line-clamp-2 max-sm:text-lg max-sm:leading-tight sm:truncate sm:text-2xl">{{ $heading ?? $title }}</h1>
                @if ($activeAssignment?->journal && $activeAssignment->role->slug !== 'author')
                    @php $journalName = $activeAssignment->journal->name; @endphp
                    <p class="mt-0.5 flex items-center gap-1.5 text-xs text-muted">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                        {{-- Nama jurnal menaut ke halaman publiknya di tab baru; halaman publik hanya terbuka bila jurnalnya aktif --}}
                        @if ($activeAssignment->journal->isActive())
                            <a href="{{ route('journal.home', $activeAssignment->journal) }}" target="_blank" rel="noopener"
                               title="Buka halaman publik jurnal (tab baru)" aria-label="{{ $journalName }}, buka halaman publik jurnal di tab baru"
                               class="group -my-1 flex min-w-0 items-center gap-1 rounded py-1 transition hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">
                                <span class="truncate underline-offset-2 group-hover:underline">{{ $journalName }}</span>
                                <x-icon name="external-link" class="h-3 w-3 shrink-0" />
                            </a>
                        @else
                            <span class="truncate">{{ $journalName }}</span>
                        @endif
                    </p>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                <x-header-notifications />
                <x-profile-menu />
            </div>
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
