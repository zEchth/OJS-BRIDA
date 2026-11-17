{{-- components/side-panel.blade.php
     Panel samping berisi form: meluncur dari kanan ke kiri, dibuka/ditutup lewat variabel Alpine milik elemen induk.
     Props : model (nama variabel Alpine boolean di induk, mis. "editOpen"), title, action, method (POST bawaan | PUT | DELETE),
             submit (label tombol kirim), width (kelas max-w, bawaan max-w-3xl)
     Slot  : isi form. Header berisi judul dan tombol X; footer berisi Batal dan tombol kirim. --}}
@props(['model', 'title', 'action', 'method' => 'POST', 'submit' => 'Simpan', 'width' => 'max-w-3xl'])

@php $titleId = $model.'-panel-'.substr(md5($action), 0, 6); @endphp

<div x-show="{{ $model }}" x-cloak class="fixed inset-0 m-0! z-[70]" role="dialog" aria-modal="true" aria-labelledby="{{ $titleId }}"
     x-on:keydown.escape.window="{{ $model }} = false">
    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="{{ $model }}" x-transition.opacity.duration.200ms x-on:click="{{ $model }} = false" aria-hidden="true"></div>

    <form method="POST" action="{{ $action }}"
          x-show="{{ $model }}" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
          x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
          class="absolute inset-y-0 right-0 flex w-full {{ $width }} flex-col overflow-hidden rounded-l-2xl border-l border-line-strong bg-white shadow-pop">
        @csrf
        @if ($method !== 'POST') @method($method) @endif

        <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
            <h2 id="{{ $titleId }}" class="text-base font-bold tracking-tight text-ink">{{ $title }}</h2>
            <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50" x-on:click="{{ $model }} = false" aria-label="Tutup">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </header>

        <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-4">
            {{ $slot }}
        </div>

        <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
            <x-button type="button" variant="outline" x-on:click="{{ $model }} = false">Batal</x-button>
            <x-button type="submit" variant="gold">{{ $submit }}</x-button>
        </footer>
    </form>
</div>
