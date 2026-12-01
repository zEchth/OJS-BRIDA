{{-- components/file-row.blade.php
     Baris berkas yang sudah tersimpan, bergaya sama dengan baris pada <x-file-upload>: ikon atau miniatur, nama (tertaut bila ada alamat),
     keterangan, lencana status, dan ikon hapus di kanan.
     Props : name, url (opsional), meta (mis. ukuran), thumb (alamat gambar mini, opsional), badge (teks lencana, opsional),
             deleteAction (alamat route DELETE; tanpa ini tidak ada ikon hapus), confirm (pesan konfirmasi hapus),
             deleteDisabled (ikon hapus tampil tetapi nonaktif), deleteTitle (teks bantuan ikon hapus, mis. alasan nonaktif)
     Tanpa thumb, tautan dianggap unduhan (atribut download) agar tidak memicu peringatan "berkas belum diunggah"
     dari <x-file-upload submit>; dengan thumb, tautan membuka gambar seperti biasa. --}}
@props(['name', 'url' => null, 'meta' => null, 'thumb' => null, 'badge' => null, 'deleteAction' => null, 'confirm' => 'Hapus berkas ini?', 'deleteDisabled' => false, 'deleteTitle' => 'Hapus berkas ini'])

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-md border border-line-strong bg-white px-3 py-2 text-sm']) }}>
    @if ($thumb)
        <img src="{{ $thumb }}" alt="" class="h-12 w-9 shrink-0 rounded-md object-cover">
    @else
        <x-icon name="file-text" class="h-4 w-4 shrink-0 text-muted" />
    @endif

    <span class="min-w-0 flex-1">
        @if ($url)
            <a href="{{ $url }}" @if (! $thumb) download @endif class="block truncate font-semibold text-ink underline decoration-gold underline-offset-2">{{ $name }}</a>
        @else
            <span class="block truncate font-semibold text-ink">{{ $name }}</span>
        @endif
        @if ($meta)
            <span class="block text-xs text-muted">{{ $meta }}</span>
        @endif
    </span>

    @if ($badge)
        <x-badge tone="ok">{{ $badge }}</x-badge>
    @endif

    @if ($deleteAction)
        <form method="POST" action="{{ $deleteAction }}" data-confirm="{{ $confirm }}">
            @csrf
            @method('DELETE')
            <button type="submit" @disabled($deleteDisabled) class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-bad focus:outline-none focus-visible:ring-2 focus-visible:ring-gold/50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-muted"
                    title="{{ $deleteTitle }}" aria-label="Hapus {{ $name }}">
                <x-icon name="trash" class="h-4 w-4" />
            </button>
        </form>
    @endif
</div>
