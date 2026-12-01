{{-- components/header-notifications.blade.php -- Lonceng notifikasi di header dasbor, dengan angka belum dibaca.
     Memakai $unreadCount yang dibagikan ShareActiveContext. --}}
@php
    $active = request()->routeIs('notifications.*');
    $label  = $unreadCount > 0 ? 'Notifikasi, '.$unreadCount.' belum dibaca' : 'Notifikasi';
@endphp

<a href="{{ route('notifications.index') }}" title="Notifikasi" aria-label="{{ $label }}" @if ($active) aria-current="page" @endif
   class="relative inline-flex h-10 w-10 pointer-coarse:h-11 pointer-coarse:w-11 shrink-0 items-center justify-center rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 {{ $active ? 'bg-gold-soft text-gold-dark' : 'text-ink hover:bg-sand' }}">
    <x-icon name="bell" class="h-5 w-5" />
    @if ($unreadCount > 0)
        <span class="absolute right-0 top-0 rounded-full bg-gold px-1.5 text-2xs font-bold leading-4 tabular-nums text-ink ring-2 ring-cream" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
    @endif
</a>
