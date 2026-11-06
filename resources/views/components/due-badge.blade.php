@props(['at' => null])

@php
    $due  = $at ? \Illuminate\Support\Carbon::parse($at) : null;
    $days = $due ? (int) ceil(abs(now()->diffInDays($due))) : 0;
@endphp

@if (! $due)
    <span class="text-muted">-</span>
@elseif ($due->isPast())
    <x-badge tone="bad">Terlambat {{ max($days, 1) }} hari</x-badge>
@elseif ($due->lte(now()->addDays(3)))
    <x-badge tone="warn">{{ max($days, 1) }} hari lagi</x-badge>
@else
    <span class="text-sm text-ink/80">{{ $due->translatedFormat('d M Y') }}</span>
@endif