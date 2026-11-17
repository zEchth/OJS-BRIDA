{{-- components/badge.blade.php
     tone  : neutral | ok | warn | bad | gold | info | navy
--}}
@props(['tone' => 'neutral'])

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

<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded px-2.5 py-1 text-[0.6875rem] font-bold uppercase leading-none tracking-wide ring-1 ring-inset '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
