{{-- components/sidebar-item.blade.php -- Satu menu di sidebar dasbor (bentuk item dari App\Support\Navigation). Saat
     sidebar diciutkan tinggal ikon; label tetap ada untuk pembaca layar dan tooltip. Tanpa tautan = "segera". --}}
@props(['item'])

@if ($item['href'])
    <a href="{{ $item['href'] }}" title="{{ $item['label'] }}"
       @if ($item['active']) aria-current="page" @endif
       class="group relative flex items-center gap-3 rounded-md px-3 py-2.5 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0 text-sm font-medium transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 {{ $item['active'] ? 'bg-white text-navy shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
        @if ($item['active'])
            <span class="absolute -left-3 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-gold" aria-hidden="true"></span>
        @endif
        <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0 transition duration-200 {{ $item['active'] ? 'text-gold' : 'text-white/60 group-hover:text-white' }}" />
        <span class="flex-1 lg:sidebar-collapsed:sr-only">{{ $item['label'] }}</span>
    </a>
@else
    <span class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-white/40 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0" title="{{ $item['label'] }} (segera tersedia)" aria-disabled="true">
        <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0" />
        <span class="flex-1 lg:sidebar-collapsed:sr-only">{{ $item['label'] }}</span>
        <span class="lg:sidebar-collapsed:hidden rounded-full border border-white/15 px-2 py-0.5 text-2xs font-semibold">Segera</span>
    </span>
@endif
