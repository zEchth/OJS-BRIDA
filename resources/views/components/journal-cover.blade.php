@props(['journal', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-28 w-20 text-[10px]',
        'md' => 'h-40 w-28 text-xs',
        'lg' => 'h-52 w-40 text-sm',
    ];

    // Dua variasi warna sampul agar daftar tidak monoton
    $gradients = ['from-[#1f3d2e] to-navy', 'from-navy-soft to-navy'];
    $gradient  = $gradients[$journal->id % 2];
@endphp

<div {{ $attributes->merge(['class' => 'flex shrink-0 items-end rounded-md bg-linear-to-b p-3 shadow-md '.$gradient.' '.$sizes[$size]]) }}>
    <span class="line-clamp-6 font-bold leading-tight text-white">{{ $journal->name }}</span>
</div>