@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-sand text-ink',
        'ok'      => 'bg-ok-soft text-ok',
        'warn'    => 'bg-warn-soft text-warn',
        'bad'     => 'bg-bad-soft text-bad',
        'gold'    => 'bg-gold-soft text-gold-dark',
        'navy'    => 'bg-navy text-white',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide '.$tones[$tone]]) }}>
    {{ $slot }}
</span>