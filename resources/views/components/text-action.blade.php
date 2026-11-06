{{-- components/text-action.blade.php
     Aksi teks kecil di baris tabel/panel. tone: ok (Setujui) | bad (Tolak, Hapus, Lepas) | gold (Aktifkan) | neutral.
     Untuk aksi yang merusak, tetap pasang onsubmit="return confirm('...')" pada <form>-nya. --}}
@props(['tone' => 'gold', 'type' => 'submit'])

@php
    $tones = [
        'ok'      => 'text-ok hover:bg-ok-soft',
        'bad'     => 'text-bad hover:bg-bad-soft',
        'gold'    => 'text-gold-dark hover:bg-gold-soft',
        'neutral' => 'text-ink hover:bg-sand',
    ];
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => 'rounded-md px-2.5 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 '.($tones[$tone] ?? $tones['gold'])]) }}>{{ $slot }}</button>
