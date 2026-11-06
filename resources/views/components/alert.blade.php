@props(['type' => 'info'])

@php
    $styles = [
        'success' => 'border-ok/30 bg-ok-soft text-ok',
        'error'   => 'border-bad/30 bg-bad-soft text-bad',
        'warning' => 'border-warn/30 bg-warn-soft text-warn',
        'info'    => 'border-line bg-sand text-ink',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-md border px-4 py-3 text-sm '.$styles[$type]]) }} role="alert">
    {{ $slot }}
</div>