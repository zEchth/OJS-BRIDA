{{-- components/journal-avatar.blade.php
     Lencana kecil berinisial untuk daftar/tabel jurnal (sampul besar tetap x-journal-cover). --}}
@props(['journal', 'size' => 'md'])

@php
    $text = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($journal->abbreviation ?: $journal->name, 0, 2));
@endphp

<span {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center rounded-lg bg-linear-to-br from-navy to-navy-soft font-bold text-gold-soft shadow-xs '.($size === 'sm' ? 'h-8 w-8 text-xs' : 'h-10 w-10 text-sm')]) }} aria-hidden="true">{{ $text }}</span>
