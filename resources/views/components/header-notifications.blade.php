{{-- components/header-notifications.blade.php -- Lonceng notifikasi di header dasbor, dengan angka belum dibaca.
     Menekannya membuka panel berisi notifikasi terbaru, Tandai semua dibaca, dan tautan ke halaman Notifikasi.
     Membuka panel tidak menandai apa pun; notifikasi ditandai dibaca saat diklik (notifications.open). Di halaman
     Notifikasi sendiri lonceng hanya tautan, karena panelnya mengulang isi halaman. Di ponsel panel selebar layar di
     bawah header. Memakai $unreadCount yang dibagikan ShareActiveContext. --}}
@php
    $onPage = request()->routeIs('notifications.*');
    $label  = $unreadCount > 0 ? 'Notifikasi, '.$unreadCount.' belum dibaca' : 'Notifikasi';
    $latest = $onPage ? collect() : \App\Models\UserNotification::latestFor(auth()->user());
    $bell   = 'relative inline-flex h-10 w-10 pointer-coarse:h-11 pointer-coarse:w-11 shrink-0 items-center justify-center rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50';
@endphp

@if ($onPage)
    <a href="{{ route('notifications.index') }}" title="Notifikasi" aria-label="{{ $label }}" aria-current="page" class="{{ $bell }} bg-gold-soft text-gold-dark">
        <x-icon name="bell" class="h-5 w-5" />
        <x-unread-count :count="$unreadCount" />
    </a>
@else
    <div class="shrink-0 sm:relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:pageshow.window="open = false"
         x-on:keydown.escape.window="if (open) { open = false; $refs.bell.focus() }">
        <button type="button" x-ref="bell" x-on:click="open = ! open" aria-haspopup="true" aria-controls="panel-notifikasi" x-bind:aria-expanded="open.toString()"
                title="Notifikasi" aria-label="{{ $label }}" class="{{ $bell }} text-ink hover:bg-sand" x-bind:class="open && 'bg-sand'">
            <x-icon name="bell" class="h-5 w-5" />
            <x-unread-count :count="$unreadCount" />
        </button>

        {{-- Di ponsel acuan posisinya header (pembungkus tidak relative), sehingga panel selebar layar --}}
        <div id="panel-notifikasi" role="region" aria-label="Notifikasi terbaru" x-show="open" x-cloak
             x-transition:enter="transition duration-150 ease-out"
             x-transition:enter-start="-translate-y-1 scale-95 opacity-0"
             x-transition:enter-end="translate-y-0 scale-100 opacity-100"
             x-transition:leave="transition duration-100 ease-in"
             x-transition:leave-start="translate-y-0 scale-100 opacity-100"
             x-transition:leave-end="-translate-y-1 scale-95 opacity-0"
             class="absolute inset-x-3 top-full flex max-h-[75vh] origin-top-right flex-col overflow-hidden rounded-xl border border-line-strong bg-white text-ink shadow-pop sm:left-auto sm:right-0 sm:mt-2 sm:w-96">
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-line bg-sand/60 px-4 py-2.5">
                <p class="text-sm font-bold">Notifikasi</p>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read') }}">
                        @csrf
                        <button type="submit" class="rounded-md px-2 py-1 text-xs font-semibold text-gold-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>

            @if ($latest->isEmpty())
                <p class="px-4 py-6 text-center text-sm text-muted">Belum ada notifikasi.</p>
            @else
                <ul class="min-h-0 divide-y divide-line overflow-y-auto">
                    @foreach ($latest as $notification)
                        <li>
                            <a href="{{ route('notifications.open', $notification) }}"
                               class="flex items-start gap-3 px-4 py-3 transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold/50 {{ $notification->is_read ? '' : 'bg-gold-soft/40' }}">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notification->is_read ? 'bg-transparent' : 'bg-gold' }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1 wrap-anywhere">
                                    <span class="block text-sm font-semibold">{{ $notification->title }}</span>
                                    @unless ($notification->is_read)<span class="sr-only">Belum dibaca.</span>@endunless
                                    @if ($notification->message)
                                        <span class="mt-0.5 line-clamp-2 text-sm text-ink-soft">{{ $notification->message }}</span>
                                    @endif
                                    <span class="mt-1 block text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <a href="{{ route('notifications.index') }}" class="shrink-0 border-t border-line px-4 py-3 text-center text-sm font-semibold text-ink transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold/50">Lihat semua notifikasi</a>
        </div>
    </div>
@endif
