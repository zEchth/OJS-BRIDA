{{-- components/unread-count.blade.php -- Angka belum dibaca di sudut lonceng notifikasi, maksimum "99+". --}}
@props(['count'])

@if ($count > 0)
    <span class="absolute right-0 top-0 rounded-full bg-gold px-1.5 text-2xs font-bold leading-4 tabular-nums text-ink ring-2 ring-cream" aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
@endif
