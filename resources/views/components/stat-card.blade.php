@props(['label', 'value', 'tone' => null, 'hint' => null])

@php
    $color = match ($tone) {
        'warn'  => 'text-warn',
        'bad'   => 'text-bad',
        'ok'    => 'text-ok',
        default => 'text-ink',
    };
@endphp

<div class="rounded-xl border border-line bg-white px-5 py-4">
    <p class="text-[11px] font-bold uppercase tracking-wide text-muted">{{ $label }}</p>
    <p class="mt-2 text-3xl font-bold tracking-tight {{ $color }}">
        {{ is_numeric($value) ? number_format($value, 0, ',', '.') : $value }}
    </p>
    @if ($hint)
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>