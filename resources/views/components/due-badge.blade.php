{{-- components/due-badge.blade.php
     Tenggat: teks biasa -> "N hari lagi" (kuning, <= 3 hari) -> "Terlambat N hari" (merah).
     Arahkan kursor ke badge untuk melihat tanggal lengkap. --}}
@props(['at' => null])

@php
    $due  = $at ? \Illuminate\Support\Carbon::parse($at) : null;
    $days = $due ? (int) ceil(abs(now()->diffInDays($due))) : 0;
    $full = $due?->translatedFormat('l, d F Y');
@endphp

@if (! $due)
    <span class="text-muted">-</span>
@elseif ($due->isPast())
    <x-badge tone="bad" :dot="true" :pulse="true" :title="$full">Terlambat {{ max($days, 1) }} hari</x-badge>
@elseif ($due->lte(now()->addDays(3)))
    <x-badge tone="warn" :dot="true" :pulse="true" :title="$full">{{ max($days, 1) }} hari lagi</x-badge>
@else
    <span class="text-sm tabular-nums text-ink/80" title="{{ $full }}">{{ $due->translatedFormat('d M Y') }}</span>
@endif
