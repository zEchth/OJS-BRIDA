{{-- components/sidebar-item.blade.php -- Satu menu di sidebar dasbor (bentuk item dari App\Support\Navigation). Saat
     sidebar diciutkan tinggal ikon; label tetap ada untuk pembaca layar dan tooltip. Tanpa tautan = "segera".
     `count` = angka antrean (tampil bila lebih dari 0); saat sidebar diciutkan menjadi titik emas. --}}
@props(['item', 'count' => 0])

@if ($item['href'])
    <a href="{{ $item['href'] }}" title="{{ $item['label'] }}{{ $count > 0 ? ' ('.$count.')' : '' }}"
       @if ($item['active']) aria-current="page" @endif
       class="group relative flex items-center gap-3 rounded-md px-3 py-2.5 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0 text-sm font-medium transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 {{ $item['active'] ? 'bg-white text-navy shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
        @if ($item['active'])
            <span class="absolute -left-3 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-gold" aria-hidden="true"></span>
        @endif
        <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0 transition duration-200 {{ $item['active'] ? 'text-gold' : 'text-white/60 group-hover:text-white' }}" />
        <span class="flex-1 lg:sidebar-collapsed:sr-only">{{ $item['label'] }}</span>
        @if ($count > 0)
            <span class="rounded-full px-2 py-0.5 text-xs font-bold tabular-nums lg:sidebar-collapsed:sr-only {{ $item['active'] ? 'bg-gold-soft text-gold-dark' : 'bg-white/15 text-white' }}">{{ $count }}</span>
            <span class="absolute right-2 top-2 hidden h-2 w-2 rounded-full bg-gold lg:sidebar-collapsed:block" aria-hidden="true"></span>
        @endif
    </a>
@else
    <span class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-white/40 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0" title="{{ $item['label'] }} (segera tersedia)" aria-disabled="true">
        <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0" />
        <span class="flex-1 lg:sidebar-collapsed:sr-only">{{ $item['label'] }}</span>
        <span class="lg:sidebar-collapsed:hidden rounded-full border border-white/15 px-2 py-0.5 text-2xs font-semibold">Segera</span>
    </span>
@endif
