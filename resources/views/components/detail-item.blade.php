{{-- components/detail-item.blade.php
     Satu pasang label dan nilai pada halaman detail (hanya baca). Props: label, value. Nilai juga bisa lewat slot.
     Nilai kosong tampil sebagai "Belum diisi". --}}
@props(['label', 'value' => null])

@php $hasValue = filled($value) || $slot->isNotEmpty(); @endphp

<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <dt class="text-xs font-semibold text-ink-soft">{{ $label }}</dt>
    <dd class="mt-1 break-words text-sm {{ $hasValue ? 'text-ink' : 'text-muted' }}">
        @if ($slot->isNotEmpty()){{ $slot }}@elseif (filled($value)){{ $value }}@else Belum diisi @endif
    </dd>
</div>
