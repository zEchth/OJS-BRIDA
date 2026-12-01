{{-- components/interest-tag.blade.php -- Label satu bidang keahlian. Atribut diteruskan, mis. x-text di dalam x-for. --}}
<span {{ $attributes->class('max-w-full truncate rounded-full bg-gold-soft px-2.5 py-1 text-xs font-semibold text-gold-dark ring-1 ring-inset ring-gold/25') }}>{{ $slot }}</span>
