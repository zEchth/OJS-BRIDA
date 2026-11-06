{{-- components/badge.blade.php
     tone  : neutral | ok | warn | bad | gold | info | navy
     dot   : titik status di kiri label
     pulse : titik berdenyut, hanya untuk yang butuh perhatian segera (mis. terlambat) --}}
@props(['tone' => 'neutral', 'dot' => false, 'pulse' => false])

@php
    $tones = [
        'neutral' => 'bg-sand text-ink/80 ring-line',
        'ok'      => 'bg-ok-soft text-ok ring-ok/20',
        'warn'    => 'bg-warn-soft text-warn ring-warn/25',
        'bad'     => 'bg-bad-soft text-bad ring-bad/20',
        'gold'    => 'bg-gold-soft text-gold-dark ring-gold/25',
        'info'    => 'bg-info-soft text-info ring-info/20',
        'navy'    => 'bg-navy text-white ring-navy-soft',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-bold uppercase leading-none tracking-wide ring-1 ring-inset '.($tones[$tone] ?? $tones['neutral'])]) }}>
    @if ($dot)
        <span class="relative flex h-1.5 w-1.5" aria-hidden="true">
            @if ($pulse)
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-current opacity-60 motion-reduce:hidden"></span>
            @endif
            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-current"></span>
        </span>
    @endif
    {{ $slot }}
</span>
