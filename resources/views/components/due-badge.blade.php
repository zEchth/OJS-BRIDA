{{-- components/due-badge.blade.php
     Tenggat: teks biasa -> "N hari lagi" (kuning, <= 3 hari) -> "Terlambat N hari" (merah).
     Arahkan kursor ke badge untuk melihat tanggal lengkap.
     Prop urgentOnly: hanya tampil bila sudah terlambat atau sisa <= 3 hari (tanpa mengulang tanggal bila tanggalnya sudah ditulis di sebelahnya).
     Prop closed: tugasnya sudah tidak berjalan, jadi hanya tanggalnya yang tampil, tanpa peringatan. --}}
@props(['at' => null, 'urgentOnly' => false, 'closed' => false])

@php
    $due  = $at ? \Illuminate\Support\Carbon::parse($at) : null;
    $days = $due ? (int) ceil(abs(now()->diffInDays($due))) : 0;
    $full = $due?->translatedFormat('l, d F Y');
@endphp

@if (! $due)
    @unless ($urgentOnly)<span class="text-muted">-</span>@endunless
@elseif (! $closed && $due->isPast())
    <x-badge tone="bad" :title="$full">Terlambat {{ max($days, 1) }} hari</x-badge>
@elseif (! $closed && $due->lte(now()->addDays(3)))
    <x-badge tone="warn" :title="$full">{{ max($days, 1) }} hari lagi</x-badge>
@elseif (! $urgentOnly)
    <span class="text-sm tabular-nums text-ink-soft" title="{{ $full }}">{{ $due->translatedFormat('d M Y') }}</span>
@endif
