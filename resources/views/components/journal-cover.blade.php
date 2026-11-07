@props(['journal', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-28 w-20 text-[10px]',
        'md' => 'h-40 w-28 text-xs',
        'lg' => 'h-52 w-40 text-sm',
        'xl' => 'h-72 w-52 text-base',
    ];

    // Dua variasi warna sampul agar daftar tidak monoton
    $gradients = ['from-[#1f3d2e] to-navy', 'from-navy-soft to-navy'];
    $gradient  = $gradients[$journal->id % 2];
    $coverUrl  = $journal->coverUrl();
@endphp

@if ($coverUrl)
    <img src="{{ $coverUrl }}" alt="Sampul {{ $journal->name }}" loading="lazy"
         {{ $attributes->merge(['class' => 'shrink-0 rounded-md bg-sand object-cover shadow-md '.$sizes[$size]]) }}>
@else
    <div {{ $attributes->merge(['class' => 'flex shrink-0 items-end rounded-md bg-linear-to-b p-3 shadow-md '.$gradient.' '.$sizes[$size]]) }}>
        <span class="line-clamp-6 font-bold leading-tight text-white">{{ $journal->name }}</span>
    </div>
@endif
