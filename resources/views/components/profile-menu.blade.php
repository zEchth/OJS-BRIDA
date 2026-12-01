{{-- components/profile-menu.blade.php -- Menu profil di kanan header dasbor: avatar dan peran aktif; isinya nama dan email,
     pemilih jurnal & peran (bila lebih dari satu), Pengaturan akun, beranda publik, dan Keluar.
     Memakai $activeAssignment dan $myAssignments yang dibagikan ShareActiveContext. --}}
@php
    $user    = auth()->user();
    $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    $role    = $activeAssignment?->role->name ?? 'Belum ada peran';
    $item    = 'flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm transition focus:outline-none focus-visible:ring-2';
@endphp

<div class="relative shrink-0" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
    <button type="button" x-on:click="open = ! open" aria-haspopup="true" aria-controls="menu-profil" x-bind:aria-expanded="open.toString()"
            aria-label="Menu profil: {{ $user->name }}, {{ $role }}" title="{{ $user->name }}"
            class="flex items-center gap-2 rounded-full border border-transparent p-0.5 text-left transition hover:bg-sand focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 md:border-line-strong md:bg-white md:pr-3"
            x-bind:class="open && 'bg-sand!'">
        @if ($user->photoUrl())
            <img src="{{ $user->photoUrl() }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
        @else
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold text-sm font-bold text-ink" aria-hidden="true">{{ $initial }}</span>
        @endif
        <span class="hidden max-w-40 truncate text-sm font-semibold md:block">{{ $role }}</span>
        <x-icon name="chevron-down" class="hidden h-4 w-4 shrink-0 text-muted transition md:block" x-bind:class="open && 'rotate-180'" />
    </button>

    <div id="menu-profil" x-show="open" x-cloak
         x-transition:enter="transition duration-150 ease-out"
         x-transition:enter-start="-translate-y-1 scale-95 opacity-0"
         x-transition:enter-end="translate-y-0 scale-100 opacity-100"
         x-transition:leave="transition duration-100 ease-in"
         x-transition:leave-start="translate-y-0 scale-100 opacity-100"
         x-transition:leave-end="-translate-y-1 scale-95 opacity-0"
         class="absolute right-0 top-full mt-2 flex max-h-[75vh] w-72 max-w-[calc(100vw-2rem)] origin-top-right flex-col overflow-y-auto rounded-xl border border-line-strong bg-white text-ink shadow-pop">
        <div class="flex items-center gap-3 border-b border-line bg-sand/60 px-4 py-3">
            @if ($user->photoUrl())
                <img src="{{ $user->photoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold text-sm font-bold text-ink" aria-hidden="true">{{ $initial }}</span>
            @endif
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-bold">{{ $user->name }}</span>
                <span class="block truncate text-xs text-muted">{{ $user->email }}</span>
                <span class="mt-0.5 block truncate text-xs font-semibold text-gold-dark">{{ $role }}</span>
            </span>
        </div>

        <div class="p-2">
            @if ($myAssignments->count() > 1)
                <p class="px-3 pb-1 pt-1 eyebrow font-bold text-muted">Ganti peran</p>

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

            <a href="{{ route('settings.profile') }}" class="{{ $item }} hover:bg-sand focus-visible:ring-gold/50">
                <x-icon name="settings" class="h-4 w-4" /> Pengaturan akun
            </a>
            <a href="{{ route('home') }}" class="{{ $item }} hover:bg-sand focus-visible:ring-gold/50">
                <x-icon name="home" class="h-4 w-4" /> Ke beranda publik
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $item }} text-bad hover:bg-bad-soft focus-visible:ring-bad/40">
                    <x-icon name="log-out" class="h-4 w-4" /> Keluar
                </button>
            </form>
        </div>
    </div>
</div>
