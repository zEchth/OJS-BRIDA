{{-- components/due-flag.blade.php
     Garis penanda di tepi kiri baris tabel: merah bila terlambat, kuning bila tenggat <= 3 hari.
     Letakkan di dalam <td class="relative"> pertama pada baris. Tidak menampilkan apa pun bila tenggat masih lama. --}}
@props(['at' => null])

@php
    $due  = $at ? \Illuminate\Support\Carbon::parse($at) : null;
    $tone = ! $due ? null : ($due->isPast() ? 'bg-bad' : ($due->lte(now()->addDays(3)) ? 'bg-warn' : null));
@endphp

@if ($tone)
    <span class="absolute inset-y-0 left-0 w-[0.1875rem] {{ $tone }}" aria-hidden="true"></span>
@endif
