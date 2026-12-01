{{-- components/detail-item.blade.php
     Satu pasang label dan nilai pada halaman detail (hanya baca). Props: label, value, row. Nilai juga bisa lewat slot.
     Nilai kosong tampil sebagai "Belum diisi". Dengan `row`, item menjadi satu baris daftar: label berlebar tetap di
     kiri dan nilai di kanan (di ponsel label di atas nilai); garis pemisah diberi lewat class pemanggil. --}}
@props(['label', 'value' => null, 'row' => false])

@php $hasValue = filled($value) || $slot->isNotEmpty(); @endphp

<div {{ $attributes->class(['min-w-0', 'grid content-start gap-x-4 gap-y-1 px-panel py-3.5 sm:grid-cols-[9rem_minmax(0,1fr)] sm:items-baseline' => $row]) }}>
    <dt @class(['font-semibold text-ink-soft', 'text-xs' => ! $row, 'text-sm' => $row])>{{ $label }}</dt>
    <dd @class(['min-w-0 break-words text-sm', 'mt-1' => ! $row, 'text-ink' => $hasValue, 'text-muted' => ! $hasValue])>
        @if ($slot->isNotEmpty()){{ $slot }}@elseif (filled($value)){{ $value }}@else Belum diisi @endif
    </dd>
</div>
