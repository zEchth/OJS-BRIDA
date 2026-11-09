{{-- components/accreditation-alert.blade.php
     Peringatan status akreditasi untuk pengelola: sudah berakhir, segera berakhir, atau perlu dilengkapi.
     Tidak menampilkan apa pun bila akreditasi sehat atau jurnal belum terakreditasi. Props: journal. --}}
@props(['journal'])

@php
    $latest = $journal->exists ? $journal->accreditations()->first() : null;
    $status = $latest?->status();
@endphp

@if ($status === 'expired')
    <x-alert type="warning" title="Akreditasi sudah berakhir" {{ $attributes }}>
        Masa berlaku {{ $latest->label }} habis pada {{ $latest->valid_until->translatedFormat('j F Y') }}, sehingga tidak ditampilkan di situs publik.
        <a href="#akreditasi" class="font-semibold underline underline-offset-4">Perbarui peringkat dan nomor SK yang baru</a>.
    </x-alert>
@elseif ($status === 'expiring')
    <x-alert type="warning" title="Akreditasi segera berakhir" {{ $attributes }}>
        Masa berlaku {{ $latest->label }} habis dalam {{ $latest->daysLeft() }} hari ({{ $latest->valid_until->translatedFormat('j F Y') }}). Setelah itu peringkat tidak lagi tampil di situs publik.
        <a href="#akreditasi" class="font-semibold underline underline-offset-4">Perbarui bila sudah diperpanjang</a>.
    </x-alert>
@elseif ($status === 'incomplete')
    <x-alert type="info" title="Data akreditasi perlu dilengkapi" {{ $attributes }}>
        Nomor SK dan tanggal berakhir {{ $latest->label }} belum diisi lengkap, sehingga pengunjung belum bisa memverifikasinya.
        <a href="#akreditasi" class="font-semibold underline underline-offset-4">Lengkapi sekarang</a>.
    </x-alert>
@endif
