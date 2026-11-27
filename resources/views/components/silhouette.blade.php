{{-- components/silhouette.blade.php
     Siluet latar dekoratif bertema jurnal dari public/images/hero-siluet.svg atau .png, dipakai pembuka beranda dan pita jurnal.
     Posisi, ukuran, dan transparansi diatur pemanggil lewat class; tanpa berkas tidak merender apa pun. --}}
@php
    $file = collect(['hero-siluet.svg', 'hero-siluet.png'])->first(fn ($name) => file_exists(public_path('images/'.$name)));
@endphp

@if ($file)
    {{-- ?v= mengikuti waktu ubah berkas, supaya siluet yang diganti tidak tertahan cache browser --}}
    <img src="{{ asset('images/'.$file).'?v='.filemtime(public_path('images/'.$file)) }}" alt="" aria-hidden="true"
         {{ $attributes->merge(['class' => 'pointer-events-none absolute brightness-0']) }}>
@endif
