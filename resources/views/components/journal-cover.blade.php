@props(['journal', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-28 w-20 text-[10px]',
        'md' => 'h-40 w-28 text-xs',
        'lg' => 'h-52 w-40 text-sm',
        'xl' => 'h-72 w-52 text-base',
        'card' => 'w-40 min-h-52 self-stretch text-sm',
        'banner' => 'h-60 w-auto min-w-48 max-w-sm text-base',
    ];

    // Dua variasi warna sampul agar daftar tidak monoton
    $gradients = ['from-[#1f3d2e] to-navy', 'from-navy-soft to-navy'];
    $gradient  = $gradients[$journal->id % 2];
    $coverUrl  = $journal->coverUrl();
@endphp

@if ($coverUrl)
    <img src="{{ $coverUrl }}" alt="Sampul {{ $journal->name }}" loading="lazy"
         {{ $attributes->merge(['class' => 'shrink-0 '.($size === 'banner' ? 'bg-navy-soft object-contain' : 'bg-sand object-cover').' shadow-md '.$sizes[$size]]) }}>
@else
    <div {{ $attributes->merge(['class' => 'flex shrink-0 items-end bg-linear-to-b p-3 shadow-md '.$gradient.' '.$sizes[$size]]) }}>
        <span class="line-clamp-6 font-bold leading-tight text-white">{{ $journal->name }}</span>
    </div>
@endif
