{{-- components/form-modal.blade.php
     Modal berisi form (POST). Dibuka/ditutup lewat variabel Alpine milik elemen induk.
     Props : model (nama variabel Alpine boolean di induk, mis. "addOpen"), title, action, submit (label tombol kirim),
             method (POST bawaan | PUT | DELETE), variant (gold | danger), width (kelas max-w, bawaan max-w-lg), confirm (opsional, pesan konfirmasi)
     Slot  : isi form (kolom-kolom). Tombol Batal dan kirim ada di footer. --}}
@props(['model', 'title', 'action', 'submit' => 'Simpan', 'variant' => 'gold', 'width' => 'max-w-lg', 'confirm' => null, 'method' => 'POST'])

@php $titleId = $model.'-modal-'.substr(md5($action), 0, 6); @endphp

<div x-show="{{ $model }}" x-cloak class="fixed inset-0 m-0! z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="{{ $titleId }}">
    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="{{ $model }}" x-transition.opacity.duration.150ms x-on:click="{{ $model }} = false" aria-hidden="true"></div>

    <form method="POST" action="{{ $action }}" @if ($confirm) data-confirm="{{ $confirm }}" @endif
          x-show="{{ $model }}" x-transition.duration.150ms
          class="relative flex max-h-[90vh] w-full {{ $width }} flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
        @csrf
        @if ($method !== 'POST') @method($method) @endif

        <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
            <h2 id="{{ $titleId }}" class="text-sm font-bold tracking-tight text-ink">{{ $title }}</h2>
            <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="{{ $model }} = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
        </header>

        <div class="space-y-4 overflow-y-auto px-5 py-4">
            {{ $slot }}
        </div>

        <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
            <x-button type="button" variant="outline" x-on:click="{{ $model }} = false">Batal</x-button>
            <x-button type="submit" :variant="$variant">{{ $submit }}</x-button>
        </footer>
    </form>
</div>
