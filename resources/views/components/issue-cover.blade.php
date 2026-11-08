{{-- Sampul edisi otomatis dari nama jurnal; belum ada unggahan sampul per edisi. --}}
@props(['issue', 'journal', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'aspect-[3/4] w-full text-xs',
        'md' => 'h-40 w-28 text-xs',
        'lg' => 'h-64 w-48 text-sm',
    ];
    $gradients = ['from-[#1f3d2e] to-navy', 'from-navy-soft to-navy'];
    $gradient  = $gradients[$issue->id % 2];
@endphp

<div {{ $attributes->merge(['class' => 'flex shrink-0 items-end rounded-lg bg-linear-to-b p-3 shadow-md '.$gradient.' '.$sizes[$size]]) }}
     role="img" aria-label="Sampul {{ $journal->name }} {{ $issue->label() }}">
    <span class="line-clamp-6 font-bold leading-tight text-white">{{ $journal->name }}</span>
</div>
