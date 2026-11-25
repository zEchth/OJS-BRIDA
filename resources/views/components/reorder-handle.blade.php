{{-- components/reorder-handle.blade.php
     Pegangan seret di daftar berurutan (pola Arc Reorderable List). Letakkan di dalam baris ber-atribut data-reorder-item
     di dalam wadah x-data="reorderList({ label })". Seret pegangan untuk memindah baris; saat terfokus, panah atas/bawah
     memindah satu langkah. Urutan langsung disimpan ke data-move-url baris (atau diteruskan lewat event reorder).
     Props: label (nama butir untuk pembaca layar, mis. judul persyaratan). --}}
@props(['label'])

<button type="button" data-reorder-handle
        x-on:pointerdown="grab($event)" x-on:keydown.up.prevent="step($event, -1)" x-on:keydown.down.prevent="step($event, 1)"
        aria-label="Ubah urutan {{ $label }}. Gunakan panah atas dan bawah."
        title="Seret untuk mengubah urutan"
        {{ $attributes->merge(['class' => 'inline-flex h-8 w-8 shrink-0 cursor-grab touch-none items-center justify-center rounded-md bg-sand text-muted transition-colors hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 pointer-coarse:h-11 pointer-coarse:w-11']) }}>
    <x-icon name="grip-vertical" class="h-4 w-4" />
</button>
