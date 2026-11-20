{{-- components/form-bar.blade.php
     Bilah simpan yang menempel di bawah layar. Letakkan di dalam <form x-data="{ dirty: false }" @input="dirty = true" @change="dirty = true">.
     Slot = tombol-tombolnya. Prop note = keterangan yang tampil selama belum ada perubahan. --}}
@props(['note' => null])

<div {{ $attributes->merge(['class' => 'sticky bottom-4 z-20 flex flex-wrap items-center gap-3 rounded-xl border border-line-strong bg-white/90 px-4 py-3 shadow-pop backdrop-blur-md']) }}>
    <p class="flex items-center gap-2 text-sm text-ink" aria-live="polite">
        <span x-show="dirty" x-cloak class="flex items-center gap-2 font-medium">
            <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
            Ada perubahan yang belum disimpan
        </span>
        @if ($note)
            <span x-show="! dirty" class="text-xs text-ink-soft">{{ $note }}</span>
        @endif
    </p>

    <div class="ml-auto flex gap-3">
        {{ $slot }}
    </div>
</div>
