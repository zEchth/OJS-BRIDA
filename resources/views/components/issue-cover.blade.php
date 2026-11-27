{{-- Sampul edisi: sampul edisi bila diunggah, kalau tidak sampul jurnal, kalau tidak otomatis dari nama jurnal. --}}
@props(['issue', 'journal', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'aspect-[3/4] w-full text-xs',
        'md' => 'h-40 w-28 text-xs',
        'lg' => 'h-64 w-48 text-sm',
    ];
    $gradients = ['from-[#1f3d2e] to-navy', 'from-navy-soft to-navy'];
    $gradient  = $gradients[$issue->id % 2];
    $coverUrl  = $issue->coverUrl($journal) ?? $journal->coverUrl();
@endphp

@if ($coverUrl)
    <img src="{{ $coverUrl }}" alt="Sampul {{ $journal->name }} {{ $issue->label() }}" loading="lazy"
         {{ $attributes->merge(['class' => 'shrink-0 bg-sand object-cover shadow-cover '.$sizes[$size]]) }}>
@else
<div {{ $attributes->merge(['class' => 'flex shrink-0 items-end bg-linear-to-b p-3 shadow-cover '.$gradient.' '.$sizes[$size]]) }}
     role="img" aria-label="Sampul {{ $journal->name }} {{ $issue->label() }}">
    <span class="line-clamp-6 font-bold leading-tight text-white">{{ $journal->name }}</span>
</div>
@endif
